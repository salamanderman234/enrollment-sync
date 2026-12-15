<?php

declare(strict_types=1);

namespace EnrolmentSync\Services;

use EnrolmentSync\Repositories\EnrolmentRepository;

final readonly class DataService {
    private const int DEFAULT_LIMIT = 50;

    public function __construct(
        private EnrolmentRepository $enrolmentRepository,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getData(int $page = 1): array {
        $page = max(1, $page);
        $limit = self::DEFAULT_LIMIT;
        $offset = ($page - 1) * $limit;

        return $this->enrolmentRepository->getData($limit, $offset);
    }
}
