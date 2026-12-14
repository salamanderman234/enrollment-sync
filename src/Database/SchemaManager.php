<?php

declare(strict_types=1);

namespace EnrolmentSync\Database;

use PDO;
use RuntimeException;

final readonly class SchemaManager
{
    public function __construct(
        private PDO $pdo,
        private string $schemaPath,
    ) {
    }

    public function createSchema(): void
    {
        if (!is_file($this->schemaPath) || !is_readable($this->schemaPath)) {
            throw new RuntimeException(sprintf('Schema file not found or unreadable: %s', $this->schemaPath));
        }

        $sql = file_get_contents($this->schemaPath);
        if ($sql === false) {
            throw new RuntimeException(sprintf('Failed to read schema file: %s', $this->schemaPath));
        }

        $this->pdo->exec($sql);
    }
}
