<?php

declare(strict_types=1);

namespace EnrolmentSync\Services;

use EnrolmentSync\Repositories\UserRepository;

final readonly class UserService {
    public function __construct(
        private UserRepository $userRepository,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array {
        return $this->userRepository->findByEmail($email);
    }

    public function upsert(
        string $email,
        string $firstName,
        string $lastName,
        string $sourceUpdatedAtUtc,
    ): int {
        return $this->userRepository->upsert(
            email: $email,
            firstName: $firstName,
            lastName: $lastName,
            sourceUpdatedAtUtc: $sourceUpdatedAtUtc,
        );
    }
}
