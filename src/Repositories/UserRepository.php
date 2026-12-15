<?php

declare(strict_types=1);

namespace EnrolmentSync\Repositories;

use PDO;

final readonly class UserRepository {
    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array {
        $statement = $this->connection->prepare('
            SELECT id, email, first_name, last_name, source_updated_at, created_at, updated_at
            FROM users
            WHERE email = :email
            LIMIT 1
        ');
        $statement->execute([':email' => $email]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function upsert(
        string $email,
        string $firstName,
        string $lastName,
        string $sourceUpdatedAtUtc,
    ): int {
        $statement = $this->connection->prepare('
            WITH ins AS (
                INSERT INTO users (email, first_name, last_name, source_updated_at)
                VALUES (:email, :first_name, :last_name, :source_updated_at)
                ON CONFLICT (email) DO UPDATE
                SET
                    first_name = EXCLUDED.first_name,
                    last_name = EXCLUDED.last_name,
                    source_updated_at = EXCLUDED.source_updated_at,
                    updated_at = NOW()
                WHERE EXCLUDED.source_updated_at > users.source_updated_at
                RETURNING id
            )
            SELECT id FROM ins
            UNION ALL
            SELECT id FROM users WHERE email = :email_lookup
            LIMIT 1
        ');

        $statement->execute([
            ':email' => $email,
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':source_updated_at' => $sourceUpdatedAtUtc,
            ':email_lookup' => $email,
        ]);

        return (int) $statement->fetchColumn();
    }
}
