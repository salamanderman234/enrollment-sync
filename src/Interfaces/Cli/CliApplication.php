<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Cli;

use InvalidArgumentException;
use Throwable;

final class CliApplication {
    /**
     * @var array<string, CliCommand>
     */
    private array $commands = [];

    /**
     * @param list<CliCommand> $commands
     */
    public function __construct(array $commands) {
        foreach ($commands as $command) {
            $this->commands[$command->name()] = $command;
        }
    }

    /**
     * @param list<string> $argv
     * @param resource $stdout
     * @param resource $stderr
     */
    public function run(array $argv, mixed $stdout = STDOUT, mixed $stderr = STDERR): int {
        $name = $argv[1] ?? null;

        if ($name === null || $name === '--help' || $name === '-h') {
            $this->writeUsage($stdout);
            return $name === null ? 1 : 0;
        }

        try {
            $command = $this->commands[$name] ?? null;
            if ($command === null) {
                throw new InvalidArgumentException(sprintf('Unknown command: %s', $name));
            }

            return $command->run(array_slice($argv, 2), $stdout);
        } catch (Throwable $e) {
            fwrite($stderr, 'Error: ' . $e->getMessage() . "\n");
            return 1;
        }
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
