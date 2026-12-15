<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api\Controllers;

use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Request;

final readonly class ImportController {
    public function post(Request $request): JsonResponse {
        return new JsonResponse([
            'status' => 'not_implemented',
        ], 501);
    }
}
