<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Cli;

use EnrolmentSync\Bootstrap;
use InvalidArgumentException;
use Throwable;

final class CliApplication {
    /**
     * @param list<string> $argv
     * @param resource $stdout
     * @param resource $stderr
     */
    public function run(array $argv, mixed $stdout = STDOUT, mixed $stderr = STDERR): int {
        $command = $argv[1] ?? null;

        if ($command === null || $command === '--help' || $command === '-h') {
            $this->writeUsage($stdout);
            return $command === null ? 1 : 0;
        }

        try {
            $app = Bootstrap::create();

            return match ($command) {
                'create-schema' => $this->runCreateSchema($app, array_slice($argv, 2), $stdout),
                'import' => $this->runImport($app, array_slice($argv, 2), $stdout),
                default => throw new InvalidArgumentException(sprintf('Unknown command: %s', $command)),
            };
        } catch (Throwable $e) {
            fwrite($stderr, 'Error: ' . $e->getMessage() . "\n");
            return 1;
        }
    }

    /**
     * @param list<string> $args
     * @param resource $stdout
     */
    private function runCreateSchema(Bootstrap $app, array $args, mixed $stdout): int {
        if ($args !== []) {
            throw new InvalidArgumentException('create-schema does not accept arguments: ' . implode(' ', $args));
        }

        $app->schemaManager->createSchema();
        fwrite($stdout, "Schema created successfully.\n");

        return 0;
    }

    /**
     * @param list<string> $args
     * @param resource $stdout
     */
    private function runImport(Bootstrap $app, array $args, mixed $stdout): int {
        $options = $this->parseImportArgs($args);
        $filePath = $options['file'];
        $dryRun = $options['dryRun'];
        $format = $options['format'];

        if ($format === 'json') {
            return $this->runImportJson($app, $filePath, $dryRun, $stdout);
        }

        return $this->runImportText($app, $filePath, $dryRun, $stdout);
    }

    /**
     * @param resource $stdout
     */
    private function runImportJson(Bootstrap $app, string $filePath, bool $dryRun, mixed $stdout): int {
        $started = false;
        $first = true;

        $onRow = static function (array $row) use (&$started, &$first, $stdout): void {
            if (!$started) {
                fwrite($stdout, '{"rows":[');
                $started = true;
            }

            if (!$first) {
                fwrite($stdout, ',');
            }
            $first = false;

            fwrite($stdout, json_encode($row, JSON_THROW_ON_ERROR));
        };

        if ($dryRun) {
            $app->importService->preview($filePath, false, $onRow);
        } else {
            $app->importService->apply($filePath, false, $onRow);
        }

        if (!$started) {
            fwrite($stdout, '{"rows":[]}' . "\n");
        } else {
            fwrite($stdout, "]}\n");
        }

        return 0;
    }

    /**
     * @param resource $stdout
     */
    private function runImportText(Bootstrap $app, string $filePath, bool $dryRun, mixed $stdout): int {
        $modeLabel = $dryRun ? 'Dry-run' : 'Import';

        $onRow = static function (array $row) use ($stdout): void {
            if ($row['action'] === 'skip' || $row['action'] === 'conflict') {
                fwrite(
                    $stdout,
                    sprintf("Line %d: %s (%s)\n", $row['line'], $row['action'], $row['reason']),
                );
            }
        };

        $result = $dryRun
            ? $app->importService->preview($filePath, false, $onRow)
            : $app->importService->apply($filePath, false, $onRow);

        $s = $result['summary'];
        fwrite(
            $stdout,
            sprintf(
                "%s complete — total: %d, create: %d, update: %d, unchanged: %d, skip: %d, conflict: %d, removed: %d\n",
                $modeLabel,
                $s['total'],
                $s['create'],
                $s['update'],
                $s['unchanged'],
                $s['skip'],
                $s['conflict'],
                $s['removed'],
            ),
        );

        return 0;
    }

    /**
     * @param list<string> $args
     * @return array{file: string, dryRun: bool, format: 'json'|'text'}
     */
    private function parseImportArgs(array $args): array {
        $file = null;
        $dryRun = false;
        $format = 'text';

        $count = count($args);
        for ($i = 0; $i < $count; $i++) {
            $arg = $args[$i];

            if ($arg === '--dry-run') {
                $dryRun = true;
                continue;
            }

            if ($arg === '--file') {
                $i++;
                if ($i >= $count || str_starts_with($args[$i], '--')) {
                    throw new InvalidArgumentException('Option --file requires a CSV path.');
                }
                $file = $args[$i];
                continue;
            }

            if (str_starts_with($arg, '--file=')) {
                $file = substr($arg, 7);
                continue;
            }

            if ($arg === '--format') {
                $i++;
                if ($i >= $count || str_starts_with($args[$i], '--')) {
                    throw new InvalidArgumentException('Option --format requires json or text.');
                }
                $format = $args[$i];
                continue;
            }

            if (str_starts_with($arg, '--format=')) {
                $format = substr($arg, 9);
                continue;
            }

            throw new InvalidArgumentException(sprintf('Unknown option: %s', $arg));
        }

        if ($file === null || trim($file) === '') {
            throw new InvalidArgumentException('Missing required option: --file <csv>');
        }

        if ($format !== 'json' && $format !== 'text') {
            throw new InvalidArgumentException(sprintf('Invalid format "%s". Expected json or text.', $format));
        }

        return [
            'file' => $file,
            'dryRun' => $dryRun,
            'format' => $format,
        ];
    }

    /**
     * @param resource $stream
     */
    private function writeUsage(mixed $stream): void {
        fwrite($stream, "Usage:\n");
        fwrite($stream, "  php bin/sync create-schema\n");
        fwrite($stream, "  php bin/sync import --file <csv> [--dry-run] [--format=json|text]\n");
    }
}
