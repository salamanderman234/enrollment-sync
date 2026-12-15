<?php

declare(strict_types=1);

namespace EnrolmentSync\Repositories;

use PDO;

final readonly class ImportRunRepository {
    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * @param array<string, int> $summary
     */
    public function record(string $filename, string $fileHash, array $summary): void {
        $statement = $this->connection->prepare('
            INSERT INTO import_runs (
                filename,
                file_hash,
                total_rows,
                created_count,
                updated_count,
                unchanged_count,
                skipped_count,
                conflict_count,
                removed_count,
                completed_at
            )
            VALUES (
                :filename,
                :file_hash,
                :total_rows,
                :created_count,
                :updated_count,
                :unchanged_count,
                :skipped_count,
                :conflict_count,
                :removed_count,
                NOW()
            )
        ');

        $statement->execute([
            ':filename' => $filename,
            ':file_hash' => $fileHash,
            ':total_rows' => $summary['total'] ?? 0,
            ':created_count' => $summary['create'] ?? 0,
            ':updated_count' => $summary['update'] ?? 0,
            ':unchanged_count' => $summary['unchanged'] ?? 0,
            ':skipped_count' => $summary['skip'] ?? 0,
            ':conflict_count' => $summary['conflict'] ?? 0,
            ':removed_count' => $summary['removed'] ?? 0,
        ]);
    }
}
