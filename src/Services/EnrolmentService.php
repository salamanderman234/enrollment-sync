<?php

declare(strict_types=1);

namespace EnrolmentSync\Services;

use EnrolmentSync\Repositories\EnrolmentRepository;

final readonly class EnrolmentService {
    private const int DEFAULT_LIMIT = 50;
    private const int MAX_LIMIT = 500;

    public function __construct(
        private EnrolmentRepository $enrolmentRepository,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getData(int $page = 1, int $limit = self::DEFAULT_LIMIT): array {
        $page = max(1, $page);
        $limit = max(1, min($limit, self::MAX_LIMIT));
        $offset = ($page - 1) * $limit;

        return $this->enrolmentRepository->getData($limit, $offset);
    }

    /**
     * @param list<array{email: string, courseCode: string}> $keys
     * @return array<string, array<string, mixed>>
     */
    public function findExistingBatch(array $keys): array {
        return $this->enrolmentRepository->findByEmailAndCourseBatch($keys);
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
        return $this->enrolmentRepository->upsert(
            userId: $userId,
            courseCode: $courseCode,
            role: $role,
            startsAtUtc: $startsAtUtc,
            endsAtUtc: $endsAtUtc,
            status: $status,
            sourceUpdatedAtUtc: $sourceUpdatedAtUtc,
        );
    }

    public function update(
        int $id,
        string $role,
        string $startsAtUtc,
        string $endsAtUtc,
        string $status,
        string $sourceUpdatedAtUtc,
    ): bool {
        return $this->enrolmentRepository->update(
            id: $id,
            role: $role,
            startsAtUtc: $startsAtUtc,
            endsAtUtc: $endsAtUtc,
            status: $status,
            sourceUpdatedAtUtc: $sourceUpdatedAtUtc,
        );
    }

    public function beginSyncTracking(): void {
        $this->enrolmentRepository->initSeenKeysTable();
    }

    /**
     * @param list<array{userId: int, courseCode: string}> $keys
     */
    public function markSeenKeysBatch(array $keys): void {
        $this->enrolmentRepository->markSeenKeysBatch($keys);
    }

    public function removeUnseen(): int {
        return $this->enrolmentRepository->deleteUnseen();
    }
}
