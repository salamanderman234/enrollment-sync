<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api\Controllers;

use EnrolmentSync\Lib\Request;
use EnrolmentSync\Lib\JsonResponse;

final class ApiRoutes {
	public function handle(Request $request): JsonResponse {
        return new JsonResponse([
            'message' => 'hi',
            'query' => $request->query,
        ]);
    }
}
