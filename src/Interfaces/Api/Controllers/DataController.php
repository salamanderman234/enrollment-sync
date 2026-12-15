<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api\Controllers;

use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Request;
use EnrolmentSync\Services\EnrolmentService;

final readonly class DataController {
    public function __construct(
        private EnrolmentService $enrolmentService,
    ) {
    }

    public function get(Request $request): JsonResponse {
        $page = max(1, (int) ($request->query('page') ?? 1));
        $limit = max(1, min((int) ($request->query('limit') ?? 50), 500));
        $rows = $this->enrolmentService->getData($page, $limit);

        return new JsonResponse([
            'page' => $page,
            'limit' => $limit,
            'count' => count($rows),
            'data' => $rows,
        ]);
    }
}
