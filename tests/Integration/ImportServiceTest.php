<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Integration;

use EnrolmentSync\Bootstrap;
use PHPUnit\Framework\TestCase;

final class ImportServiceTest extends TestCase {
    private Bootstrap $app;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void {
        $this->app = Bootstrap::create();
        $this->app->schemaManager->createSchema();
        $this->app->connection->exec('TRUNCATE TABLE enrolments, users, import_runs RESTART IDENTITY CASCADE');
    }

    protected function tearDown(): void {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->tempFiles = [];
    }

    public function testPreviewDoesNotModifyDatabaseAndClassifiesInFileRules(): void {
        $csv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00',
            'bad-email,Mei,Doe,MATH200,assistant,2026-03-27T09:00:00,2026-11-27T17:00:00,active,2026-02-27T08:00:00',
            'USER1@EXAMPLE.COM,Linh,Nakamura,phy210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-12T08:00:00',
            'user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-10T08:00:00',
            'user15@example.com,John,Doe,ENG120,assistant,2026-03-14T09:00:00,2026-11-14T17:00:00,suspended,2026-02-14T08:00:00',
            'USER15@EXAMPLE.COM,Wiremu,Garcia,ENG120,teacher,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00',
        ]) . "\n";

        $path = $this->createTempCsv($csv);
        $result = $this->app->importService->preview($path);

        self::assertSame([
            ['line' => 1, 'action' => 'create', 'reason' => 'ok'],
            ['line' => 2, 'action' => 'skip', 'reason' => 'invalid_email'],
            ['line' => 3, 'action' => 'skip', 'reason' => 'duplicate_in_file'],
            ['line' => 4, 'action' => 'skip', 'reason' => 'stale_source'],
            ['line' => 5, 'action' => 'conflict', 'reason' => 'role_conflict_in_file'],
            ['line' => 6, 'action' => 'conflict', 'reason' => 'role_conflict_in_file'],
        ], $result['rows']);

        self::assertSame([], $this->app->enrolmentService->getData());
    }

    public function testApplyIsIdempotentProtectsStaleSourceAndRemovesMissingEnrolments(): void {
        $initialCsv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,linh,nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00',
            'user2@example.com,omar,doe,BIO150,assistant,2026-03-27T09:00:00,2026-11-27T17:00:00,active,2026-02-27T08:00:00',
        ]) . "\n";
        $initialPath = $this->createTempCsv($initialCsv);

        $first = $this->app->importService->apply($initialPath);
        self::assertSame(2, $first['summary']['create']);
        self::assertSame(0, $first['summary']['removed']);

        // Re-importing the exact same file must not change anything.
        $second = $this->app->importService->apply($initialPath);
        self::assertSame(2, $second['summary']['unchanged']);
        self::assertSame(0, $second['summary']['create']);
        self::assertSame(0, $second['summary']['update']);
        self::assertSame(0, $second['summary']['removed']);

        // Stale update for user1 is skipped; user2 is omitted so it is removed as source-of-truth.
        $staleAndRemovalCsv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,Changed,Name,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,suspended,2026-02-01T08:00:00',
        ]) . "\n";
        $stalePath = $this->createTempCsv($staleAndRemovalCsv);

        $third = $this->app->importService->apply($stalePath);
        self::assertSame(1, $third['summary']['skip']);
        self::assertSame(1, $third['summary']['removed']);
        self::assertSame('stale_source', $third['rows'][0]['reason']);

        $stored = $this->app->enrolmentService->getData();
        self::assertCount(1, $stored);
        self::assertSame('Linh', $stored[0]['first_name']);
        self::assertSame('active', $stored[0]['status']);

        // Newer source_updated_at updates both user display name and enrolment status.
        $updateCsv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,Linh-Updated,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,suspended,2026-02-20T08:00:00',
        ]) . "\n";
        $updatePath = $this->createTempCsv($updateCsv);

        $fourth = $this->app->importService->apply($updatePath);
        self::assertSame(1, $fourth['summary']['update']);

        $updatedStored = $this->app->enrolmentService->getData();
        self::assertCount(1, $updatedStored);
        self::assertSame('Linh-Updated', $updatedStored[0]['first_name']);
        self::assertSame('suspended', $updatedStored[0]['status']);
    }

    public function testPreviewWritesRejectsCsvForSkippedAndConflictedRows(): void {
        $csv = implode("\n", [
            'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
            'user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00',
            'bad-email,Mei,Doe,MATH200,assistant,2026-03-27T09:00:00,2026-11-27T17:00:00,active,2026-02-27T08:00:00',
        ]) . "\n";

        $csvPath = $this->createTempCsv($csv);
        $rejectsPath = $this->createTempCsv('');

        $this->app->importService->preview($csvPath, true, null, $rejectsPath);
        $rejectsContent = file_get_contents($rejectsPath);

        self::assertIsString($rejectsContent);
        self::assertStringContainsString('line,action,reason,email', $rejectsContent);
        self::assertStringContainsString('2,skip,invalid_email,bad-email', $rejectsContent);
        self::assertStringNotContainsString('user1@example.com', $rejectsContent);
    }

    private function createTempCsv(string $content): string {
        $path = tempnam(sys_get_temp_dir(), 'import_service_test_');
        self::assertIsString($path);
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }
}
