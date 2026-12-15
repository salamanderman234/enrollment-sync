<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Cli\Commands;

use EnrolmentSync\Interfaces\Cli\CliCommand;
use EnrolmentSync\Services\ImportService;
use InvalidArgumentException;

final readonly class ImportCommand implements CliCommand {
    public function __construct(
        private ImportService $importService,
    ) {
    }

    public function name(): string {
        return 'import';
    }

    public function run(array $args, mixed $stdout): int {
        $options = $this->parseArgs($args);
        $filePath = $options['file'];
        $dryRun = $options['dryRun'];

        if ($options['format'] === 'json') {
            return $this->runJson($filePath, $dryRun, $stdout);
        }

        return $this->runText($filePath, $dryRun, $stdout);
    }

    /**
     * @param resource $stdout
     */
    private function runJson(string $filePath, bool $dryRun, mixed $stdout): int {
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
            $this->importService->preview($filePath, false, $onRow);
        } else {
            $this->importService->apply($filePath, false, $onRow);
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
    private function runText(string $filePath, bool $dryRun, mixed $stdout): int {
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
            ? $this->importService->preview($filePath, false, $onRow)
            : $this->importService->apply($filePath, false, $onRow);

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
    private function parseArgs(array $args): array {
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
}
