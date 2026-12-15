<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api\Controllers;

use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Request;
use EnrolmentSync\Services\DataService;

final readonly class DataController {
    public function __construct(
        private DataService $dataService,
    ) {
    }

    public function get(Request $request): JsonResponse {
        $page = (int) ($request->query('page') ?? 1);
        $rows = $this->dataService->getData($page);

        return new JsonResponse([
            'page' => max(1, $page),
            'count' => count($rows),
            'data' => $rows,
        ]);
    }
}
