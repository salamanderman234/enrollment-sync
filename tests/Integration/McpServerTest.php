<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Integration;

use EnrolmentSync\Bootstrap;
use EnrolmentSync\Interfaces\Mcp\McpServer;
use EnrolmentSync\Interfaces\Mcp\PreviewTokenStore;
use EnrolmentSync\Interfaces\Mcp\Tools\ApplyImportTool;
use EnrolmentSync\Interfaces\Mcp\Tools\PreviewImportTool;
use PHPUnit\Framework\TestCase;

final class McpServerTest extends TestCase {
    private Bootstrap $app;
    private McpServer $server;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void {
        $this->app = Bootstrap::create();
        $this->app->schemaManager->createSchema();
        $this->app->connection->exec('TRUNCATE TABLE enrolments, users, import_runs RESTART IDENTITY CASCADE');

        $tokenStore = new PreviewTokenStore();
        $this->server = new McpServer([
            new PreviewImportTool($this->app->importService, $tokenStore),
            new ApplyImportTool($this->app->importService, $tokenStore),
        ]);
    }

    protected function tearDown(): void {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->tempFiles = [];
    }

    public function testInitializePingAndToolsList(): void {
        $init = $this->server->handleRequest('initialize');
        self::assertSame('2024-11-05', $init['result']['protocolVersion']);
        self::assertSame('enrolment-sync-mcp', $init['result']['serverInfo']['name']);

        $ping = $this->server->handleRequest('ping');
        self::assertArrayHasKey('result', $ping);

        $list = $this->server->handleRequest('tools/list');
        $names = array_column($list['result']['tools'], 'name');
        self::assertSame(['preview_import', 'apply_import'], $names);
    }

    public function testApplyImportRefusesWithoutPreviewToken(): void {
        $csv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00',
        ]) . "\n";
        $path = $this->createTempCsv($csv);

        $response = $this->server->handleRequest('tools/call', [
            'name' => 'apply_import',
            'arguments' => [
                'file_path' => $path,
                'preview_token' => 'invalid-token',
            ],
        ]);

        self::assertTrue($response['result']['isError']);
        self::assertStringContainsString('valid preview_token', $response['result']['content'][0]['text']);
        self::assertSame([], $this->app->enrolmentService->getData());
    }

    public function testPreviewThenApplyPersistsDataAndConsumesToken(): void {
        $csv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00',
        ]) . "\n";
        $path = $this->createTempCsv($csv);

        $preview = $this->server->handleRequest('tools/call', [
            'name' => 'preview_import',
            'arguments' => ['file_path' => $path],
        ]);

        self::assertFalse($preview['result']['isError']);
        $previewPayload = json_decode($preview['result']['content'][0]['text'], true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('preview_token', $previewPayload);
        self::assertSame(1, $previewPayload['summary']['create']);
        self::assertSame([], $this->app->enrolmentService->getData());

        $apply = $this->server->handleRequest('tools/call', [
            'name' => 'apply_import',
            'arguments' => [
                'file_path' => $path,
                'preview_token' => $previewPayload['preview_token'],
            ],
        ]);

        self::assertFalse($apply['result']['isError']);
        $applyPayload = json_decode($apply['result']['content'][0]['text'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('applied', $applyPayload['status']);
        self::assertSame(1, $applyPayload['summary']['create']);

        $stored = $this->app->enrolmentService->getData();
        self::assertCount(1, $stored);
        self::assertSame('user1@example.com', $stored[0]['email']);

        // Reusing the same token must be refused.
        $replay = $this->server->handleRequest('tools/call', [
            'name' => 'apply_import',
            'arguments' => [
                'file_path' => $path,
                'preview_token' => $previewPayload['preview_token'],
            ],
        ]);
        self::assertTrue($replay['result']['isError']);
    }

    public function testStdioLoopHandlesJsonRpcMessagesAndNotifications(): void {
        $input = implode("\n", [
            '{bad json',
            '{"jsonrpc":"2.0","method":"notifications/initialized"}',
            '{"jsonrpc":"2.0","id":1,"method":"ping"}',
            '{"jsonrpc":"2.0","id":2,"method":"unknown/method"}',
        ]) . "\n";

        $stdin = fopen('php://memory', 'r+b');
        $stdout = fopen('php://memory', 'r+b');
        self::assertIsResource($stdin);
        self::assertIsResource($stdout);

        try {
            fwrite($stdin, $input);
            rewind($stdin);

            $this->server->run($stdin, $stdout);
            rewind($stdout);

            $lines = array_values(array_filter(
                explode("\n", (string) stream_get_contents($stdout)),
                static fn (string $line): bool => $line !== '',
            ));

            // Notification has no id so produces 3 responses (parse error, ping, method not found).
            self::assertCount(3, $lines);

            $err = json_decode($lines[0], true, 512, JSON_THROW_ON_ERROR);
            self::assertSame(-32700, $err['error']['code']);

            $ping = json_decode($lines[1], true, 512, JSON_THROW_ON_ERROR);
            self::assertSame(1, $ping['id']);
            self::assertArrayHasKey('result', $ping);

            $notFound = json_decode($lines[2], true, 512, JSON_THROW_ON_ERROR);
            self::assertSame(2, $notFound['id']);
            self::assertSame(-32601, $notFound['error']['code']);
        } finally {
            fclose($stdin);
            fclose($stdout);
        }
    }

    private function createTempCsv(string $content): string {
        $path = tempnam(sys_get_temp_dir(), 'mcp_test_');
        self::assertIsString($path);
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }
}
