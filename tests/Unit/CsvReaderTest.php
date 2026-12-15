<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit;

use EnrolmentSync\Lib\CsvReader;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CsvReaderTest extends TestCase {
    private CsvReader $reader;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void {
        $this->reader = new CsvReader();
    }

    protected function tearDown(): void {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->tempFiles = [];
    }

    public function testReadsRowsStripsBomSkipsBlankLinesAndIgnoresExtraColumns(): void {
        $csv = "\xEF\xBB\xBFemail,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at,notes\n"
            . "user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active,2026-02-11T08:00:00,extra note\n"
            . "\n"
            . "user2@example.com,Omar,Doe,BIO150,assistant,2026-03-27T09:00:00,2026-11-27T17:00:00,active,2026-02-27T08:00:00,\n";

        $path = $this->createTempCsv($csv);
        $rows = iterator_to_array($this->reader->read($path));

        self::assertCount(2, $rows);
        self::assertArrayHasKey(1, $rows);
        self::assertArrayHasKey(2, $rows);
        self::assertSame('user1@example.com', $rows[1]['email']);
        self::assertSame('extra note', $rows[1]['notes']);
        self::assertSame('user2@example.com', $rows[2]['email']);
    }

    public function testThrowsWhenRequiredColumnIsMissing(): void {
        $csv = "email,first_name,last_name,course_code,role,starts_at,ends_at,status\n"
            . "user1@example.com,Linh,Nakamura,PHY210,student,2026-03-11T09:00:00,2026-11-11T17:00:00,active\n";

        $path = $this->createTempCsv($csv);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('source_updated_at');

        iterator_to_array($this->reader->read($path));
    }

    public function testThrowsWhenFileDoesNotExist(): void {
        $this->expectException(RuntimeException::class);

        iterator_to_array($this->reader->read('/nonexistent/path/missing.csv'));
    }

    private function createTempCsv(string $content): string {
        $path = tempnam(sys_get_temp_dir(), 'csv_reader_test_');
        self::assertIsString($path);
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }
}
