<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Mcp\Tools;

use EnrolmentSync\Interfaces\Mcp\McpTool;
use EnrolmentSync\Interfaces\Mcp\PreviewTokenStore;
use EnrolmentSync\Services\ImportService;
use InvalidArgumentException;

final readonly class PreviewImportTool implements McpTool {
    public function __construct(
        private ImportService $importService,
        private PreviewTokenStore $tokenStore,
    ) {
    }

    public function name(): string {
        return 'preview_import';
    }

    public function definition(): array {
        return [
            'name' => $this->name(),
            'description' => 'Dry-run an enrolment CSV import without modifying the database and issue a preview_token required by apply_import.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'file_path' => [
                        'type' => 'string',
                        'description' => 'Path to the enrolment CSV file.',
                    ],
                ],
                'required' => ['file_path'],
            ],
        ];
    }

    public function execute(array $arguments): array {
        $filePath = isset($arguments['file_path']) && is_string($arguments['file_path'])
            ? trim($arguments['file_path'])
            : '';

        if ($filePath === '') {
            throw new InvalidArgumentException('Missing required argument: file_path');
        }

        $token = $this->tokenStore->issue($filePath);
        $result = $this->importService->preview($filePath);

        return [
            'preview_token' => $token,
            'summary' => $result['summary'],
            'rows' => $result['rows'],
        ];
    }
}
