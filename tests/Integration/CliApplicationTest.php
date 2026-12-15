<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Integration;

use EnrolmentSync\Bootstrap;
use EnrolmentSync\Interfaces\Cli\CliApplication;
use EnrolmentSync\Interfaces\Cli\Commands\CreateSchemaCommand;
use EnrolmentSync\Interfaces\Cli\Commands\ImportCommand;
use PHPUnit\Framework\TestCase;

final class CliApplicationTest extends TestCase {
    private CliApplication $cli;
    private Bootstrap $app;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void {
        $this->app = Bootstrap::create();
        $this->app->schemaManager->createSchema();
        $this->app->connection->exec('TRUNCATE TABLE enrolments, users, import_runs RESTART IDENTITY CASCADE');

        $this->cli = new CliApplication([
            new CreateSchemaCommand($this->app->schemaManager),
            new ImportCommand($this->app->importService),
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

    public function testHelpAndMissingCommand(): void {
        $help = $this->runCli(['bin/sync', '--help']);
        self::assertSame(0, $help['exitCode']);
        self::assertStringContainsString('Usage:', $help['stdout']);
        self::assertSame('', $help['stderr']);

        $empty = $this->runCli(['bin/sync']);
        self::assertSame(1, $empty['exitCode']);
        self::assertStringContainsString('Usage:', $empty['stdout']);
    }

    public function testInvalidArgumentsAndMissingFileReturnError(): void {
        $unknownCmd = $this->runCli(['bin/sync', 'unknown']);
        self::assertSame(1, $unknownCmd['exitCode']);
        self::assertStringContainsString('Unknown command: unknown', $unknownCmd['stderr']);

        $missingFileFlag = $this->runCli(['bin/sync', 'import']);
        self::assertSame(1, $missingFileFlag['exitCode']);
        self::assertStringContainsString('Missing required option: --file', $missingFileFlag['stderr']);

        $badFormat = $this->runCli(['bin/sync', 'import', '--file=foo.csv', '--format=xml']);
        self::assertSame(1, $badFormat['exitCode']);
        self::assertStringContainsString('Invalid format "xml"', $badFormat['stderr']);

        $extraSchemaArg = $this->runCli(['bin/sync', 'create-schema', '--extra']);
        self::assertSame(1, $extraSchemaArg['exitCode']);
        self::assertStringContainsString('does not accept arguments', $extraSchemaArg['stderr']);

        $missingCsv = $this->runCli(['bin/sync', 'import', '--file=/nonexistent/missing.csv', '--dry-run']);
        self::assertSame(1, $missingCsv['exitCode']);
        self::assertStringContainsString('CSV file not found or unreadable', $missingCsv['stderr']);
    }

    public function testCreateSchemaSucceeds(): void {
        $result = $this->runCli(['bin/sync', 'create-schema']);

        self::assertSame(0, $result['exitCode']);
        self::assertStringContainsString('Schema created successfully.', $result['stdout']);
        self::assertSame('', $result['stderr']);
    }

    public function testImportDryRunJsonOutputsExactShapeWithoutModifyingDb(): void {
        $csv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00',
            'bad-email,Mei,Doe,MATH200,assistant,2026-03-27T09:00:00,2026-11-27T17:00:00,active,2026-02-27T08:00:00',
        ]) . "\n";
        $path = $this->createTempCsv($csv);

        $result = $this->runCli(['bin/sync', 'import', '--file', $path, '--dry-run', '--format=json']);

        self::assertSame(0, $result['exitCode']);
        self::assertSame('', $result['stderr']);

        $decoded = json_decode($result['stdout'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([
            'rows' => [
                ['line' => 1, 'action' => 'create', 'reason' => 'ok'],
                ['line' => 2, 'action' => 'skip', 'reason' => 'invalid_email'],
            ],
        ], $decoded);

        self::assertSame([], $this->app->enrolmentService->getData());
    }

    public function testImportApplyTextPersistsDataAndPrintsSummary(): void {
        $csv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00',
            'bad-email,Mei,Doe,MATH200,assistant,2026-03-27T09:00:00,2026-11-27T17:00:00,active,2026-02-27T08:00:00',
        ]) . "\n";
        $path = $this->createTempCsv($csv);

        $result = $this->runCli(['bin/sync', 'import', '--file=' . $path, '--format=text']);

        self::assertSame(0, $result['exitCode']);
        self::assertSame('', $result['stderr']);
        self::assertStringContainsString('Line 2: skip (invalid_email)', $result['stdout']);
        self::assertStringContainsString(
            'Import complete — total: 2, create: 1, update: 0, unchanged: 0, skip: 1, conflict: 0, removed: 0',
            $result['stdout'],
        );

        $stored = $this->app->enrolmentService->getData();
        self::assertCount(1, $stored);
        self::assertSame('user1@example.com', $stored[0]['email']);
    }

    public function testHeaderOnlyCsvOutputsEmptyJsonRows(): void {
        $csv = "email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at\n";
        $path = $this->createTempCsv($csv);

        $result = $this->runCli(['bin/sync', 'import', '--file', $path, '--dry-run', '--format=json']);

        self::assertSame(0, $result['exitCode']);
        self::assertSame("{\"rows\":[]}\n", $result['stdout']);
    }

    /**
     * @param list<string> $argv
     * @return array{exitCode: int, stdout: string, stderr: string}
     */
    private function runCli(array $argv): array {
        $stdout = fopen('php://memory', 'r+b');
        $stderr = fopen('php://memory', 'r+b');
        self::assertIsResource($stdout);
        self::assertIsResource($stderr);

        try {
            $exitCode = $this->cli->run($argv, $stdout, $stderr);
            rewind($stdout);
            rewind($stderr);

            return [
                'exitCode' => $exitCode,
                'stdout' => (string) stream_get_contents($stdout),
                'stderr' => (string) stream_get_contents($stderr),
            ];
        } finally {
            fclose($stdout);
            fclose($stderr);
        }
    }

    private function createTempCsv(string $content): string {
        $path = tempnam(sys_get_temp_dir(), 'cli_test_');
        self::assertIsString($path);
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }
}
