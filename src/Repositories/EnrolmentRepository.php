<?php

declare(strict_types=1);

namespace EnrolmentSync\Repositories;

use PDO;

final readonly class EnrolmentRepository {
    public function __construct(
        private PDO $connection,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getData(int $limit = 50, int $offset = 0): array {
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

    /**
     * @param list<array{email: string, courseCode: string}> $keys
     * @return array<string, array<string, mixed>> Map of "email\0courseCode" => row
     */
    public function findByEmailAndCourseBatch(array $keys): array {
        if ($keys === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($keys as $pair) {
            $placeholders[] = '(?, ?)';
            $params[] = $pair['email'];
            $params[] = $pair['courseCode'];
        }

        $sql = sprintf(
            'SELECT
                u.email,
                u.first_name,
                u.last_name,
                u.source_updated_at AS user_source_updated_at,
                e.course_code,
                e.role,
                e.starts_at,
                e.ends_at,
                e.status,
                e.source_updated_at AS enrolment_source_updated_at
             FROM enrolments e
             INNER JOIN users u ON u.id = e.user_id
             WHERE (u.email, e.course_code) IN (%s)',
            implode(', ', $placeholders),
        );

        $statement = $this->connection->prepare($sql);
        $statement->execute($params);

        $map = [];
        foreach ($statement->fetchAll() as $row) {
            $key = $row['email'] . "\0" . $row['course_code'];
            $map[$key] = $row;
        }

        return $map;
    }

    public function upsert(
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

    public function update(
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

    public function initSeenKeysTable(): void {
        $this->connection->exec(
            'CREATE TEMP TABLE import_seen_keys (
                user_id BIGINT NOT NULL,
                course_code TEXT NOT NULL,
                PRIMARY KEY (user_id, course_code)
            ) ON COMMIT DROP',
        );
    }

    /**
     * @param list<array{userId: int, courseCode: string}> $keys
     */
    public function markSeenKeysBatch(array $keys): void {
        if ($keys === []) {
            return;
        }

        $placeholders = [];
        $params = [];
        foreach ($keys as $pair) {
            $placeholders[] = '(?, ?)';
            $params[] = $pair['userId'];
            $params[] = $pair['courseCode'];
        }

        $sql = sprintf(
            'INSERT INTO import_seen_keys (user_id, course_code) VALUES %s ON CONFLICT DO NOTHING',
            implode(', ', $placeholders),
        );

        $statement = $this->connection->prepare($sql);
        $statement->execute($params);
    }

    public function deleteUnseen(): int {
        $deleted = $this->connection->exec(
            'DELETE FROM enrolments e
             WHERE NOT EXISTS (
                 SELECT 1 FROM import_seen_keys s
                 WHERE s.user_id = e.user_id AND s.course_code = e.course_code
             )',
        );

        return $deleted === false ? 0 : $deleted;
    }
}
