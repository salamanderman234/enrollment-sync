<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api\Controllers;

use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Request;
use EnrolmentSync\Services\ImportService;
use RuntimeException;

final readonly class ImportController {
    public function __construct(
        private ImportService $importService,
    ) {
    }

    public function post(Request $request): JsonResponse {
        $file = $request->file('file');
        if ($file === null || !$file->isValid()) {
            return new JsonResponse(['error' => 'A valid CSV file upload is required.'], 400);
        }

        $dryRun = $request->query('dry_run') === '1' || $request->query('dry_run') === 'true';

        try {
            $result = $dryRun
                ? $this->importService->preview($file->tmpPath)
                : $this->importService->apply($file->tmpPath);
        } catch (RuntimeException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 400);
        }

        return new JsonResponse($result);
    }
}
