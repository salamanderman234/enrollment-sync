<?php

declare(strict_types=1);

namespace EnrolmentSync\Repositories;

use PDO;
use Throwable;

final class Repository
{
    private const int IMPORT_ADVISORY_LOCK_KEY = 1001;

    public function __construct(
        private readonly PDO $connection,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getData(int $limit = 50, int $offset = 0): array
    {
        $limit = max(1, min($limit, 500));
        $offset = max(0, $offset);

        $statement = $this->connection->prepare('
            SELECT
                e.id,
                u.email,
                u.first_name,
                u.last_name,
                e.course_code,
                e.role,
                e.starts_at,
                e.ends_at,
                e.status,
                e.source_updated_at
            FROM enrolments e
            INNER JOIN users u ON u.id = e.user_id
            ORDER BY e.id ASC
            LIMIT :limit OFFSET :offset
        ');

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function upsertUser(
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

    public function upsertEnrolment(
        int $userId,
        string $courseCode,
        string $role,
        string $startsAtUtc,
        string $endsAtUtc,
        string $status,
        string $sourceUpdatedAtUtc,
    ): bool {
        $statement = $this->connection->prepare('
            INSERT INTO enrolments (
                user_id, course_code, role, starts_at, ends_at, status, source_updated_at
            )
            VALUES (
                :user_id, :course_code, :role, :starts_at, :ends_at, :status, :source_updated_at
            )
            ON CONFLICT (user_id, course_code) DO UPDATE
            SET
                role = EXCLUDED.role,
                starts_at = EXCLUDED.starts_at,
                ends_at = EXCLUDED.ends_at,
                status = EXCLUDED.status,
                source_updated_at = EXCLUDED.source_updated_at,
                updated_at = NOW()
            WHERE EXCLUDED.source_updated_at > enrolments.source_updated_at
              AND (
                  enrolments.role IS DISTINCT FROM EXCLUDED.role
                  OR enrolments.starts_at IS DISTINCT FROM EXCLUDED.starts_at
                  OR enrolments.ends_at IS DISTINCT FROM EXCLUDED.ends_at
                  OR enrolments.status IS DISTINCT FROM EXCLUDED.status
              )
        ');

        $statement->execute([
            ':user_id' => $userId,
            ':course_code' => $courseCode,
            ':role' => $role,
            ':starts_at' => $startsAtUtc,
            ':ends_at' => $endsAtUtc,
            ':status' => $status,
            ':source_updated_at' => $sourceUpdatedAtUtc,
        ]);

        return $statement->rowCount() > 0;
    }

    public function updateEnrolment(
        int $id,
        string $role,
        string $startsAtUtc,
        string $endsAtUtc,
        string $status,
        string $sourceUpdatedAtUtc,
    ): bool {
        $statement = $this->connection->prepare('
            UPDATE enrolments
            SET
                role = :role,
                starts_at = :starts_at,
                ends_at = :ends_at,
                status = :status,
                source_updated_at = :source_updated_at,
                updated_at = NOW()
            WHERE id = :id
              AND source_updated_at < :source_updated_at_check
        ');

        $statement->execute([
            ':id' => $id,
            ':role' => $role,
            ':starts_at' => $startsAtUtc,
            ':ends_at' => $endsAtUtc,
            ':status' => $status,
            ':source_updated_at' => $sourceUpdatedAtUtc,
            ':source_updated_at_check' => $sourceUpdatedAtUtc,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function runInImportTransaction(callable $callback): mixed
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare('SELECT pg_advisory_xact_lock(:key)');
            $statement->bindValue(':key', self::IMPORT_ADVISORY_LOCK_KEY, PDO::PARAM_INT);
            $statement->execute();

            $result = $callback();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $e;
        }
    }
}
