<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Cli\Commands;

use EnrolmentSync\Database\SchemaManager;
use EnrolmentSync\Interfaces\Cli\CliCommand;
use InvalidArgumentException;

final readonly class CreateSchemaCommand implements CliCommand {
    public function __construct(
        private SchemaManager $schemaManager,
    ) {
    }

    public function name(): string {
        return 'create-schema';
    }

    public function run(array $args, mixed $stdout): int {
        if ($args !== []) {
            throw new InvalidArgumentException('create-schema does not accept arguments: ' . implode(' ', $args));
        }

        $this->schemaManager->createSchema();
        fwrite($stdout, "Schema created successfully.\n");

        return 0;
    }
}
