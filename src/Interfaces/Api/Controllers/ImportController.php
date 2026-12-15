<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api\Controllers;

use EnrolmentSync\Lib\CsvResponse;
use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Request;
use EnrolmentSync\Lib\Response;
use EnrolmentSync\Services\ImportService;
use RuntimeException;

final readonly class ImportController {
    public function __construct(
        private ImportService $importService,
    ) {
    }

    public function post(Request $request): Response {
        $file = $request->file('file');
        if ($file === null || !$file->isValid()) {
            return new JsonResponse(['error' => 'A valid CSV file upload is required.'], 400);
        }

        $format = $request->query('format');
        if ($format === 'rejects') {
            return $this->downloadRejects($file->tmpPath);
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

    private function downloadRejects(string $filePath): Response {
        $tempPath = tempnam(sys_get_temp_dir(), 'rejects_');
        if ($tempPath === false) {
            return new JsonResponse(['error' => 'Failed to create temporary rejects file.'], 500);
        }

        try {
            $this->importService->preview($filePath, false, null, $tempPath);
            $content = file_get_contents($tempPath);
            if ($content === false) {
                return new JsonResponse(['error' => 'Failed to read generated rejects CSV.'], 500);
            }

            return new CsvResponse($content, 'rejects.csv');
        } catch (RuntimeException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 400);
        } finally {
            if (is_file($tempPath)) {
                unlink($tempPath);
            }
        }
    }
}
