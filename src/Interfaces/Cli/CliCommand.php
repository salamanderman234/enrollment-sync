<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Cli;

interface CliCommand {
    public function name(): string;

    /**
     * @param list<string> $args
     * @param resource $stdout
     */
    public function run(array $args, mixed $stdout): int;
}
