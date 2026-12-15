<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Mcp\Tools;

use EnrolmentSync\Interfaces\Mcp\McpTool;
use EnrolmentSync\Interfaces\Mcp\PreviewTokenStore;
use EnrolmentSync\Services\ImportService;
use InvalidArgumentException;

final readonly class ApplyImportTool implements McpTool {
    public function __construct(
        private ImportService $importService,
        private PreviewTokenStore $tokenStore,
    ) {
    }

    public function name(): string {
        return 'apply_import';
    }

    public function definition(): array {
        return [
            'name' => $this->name(),
            'description' => 'Apply an enrolment CSV import to PostgreSQL. Requires a valid preview_token issued by preview_import for the same file.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'file_path' => [
                        'type' => 'string',
                        'description' => 'Path to the enrolment CSV file.',
                    ],
                    'preview_token' => [
                        'type' => 'string',
                        'description' => 'Token returned by preview_import for this exact file.',
                    ],
                ],
                'required' => ['file_path', 'preview_token'],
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

        $token = isset($arguments['preview_token']) && is_string($arguments['preview_token'])
            ? $arguments['preview_token']
            : '';

        $this->tokenStore->consume($token, $filePath);

        $result = $this->importService->apply($filePath);

        return [
            'status' => 'applied',
            'summary' => $result['summary'],
            'rows' => $result['rows'],
        ];
    }
}
