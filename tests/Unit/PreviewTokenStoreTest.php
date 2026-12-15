<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit;

use EnrolmentSync\Interfaces\Mcp\PreviewTokenStore;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PreviewTokenStoreTest extends TestCase {
    private PreviewTokenStore $store;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void {
        $this->store = new PreviewTokenStore();
    }

    protected function tearDown(): void {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->tempFiles = [];
    }

    public function testIssueAndConsumeSucceedsOnceForSameFile(): void {
        $path = $this->createTempFile("a,b\n1,2\n");
        $token = $this->store->issue($path);

        self::assertNotSame('', $token);
        $this->store->consume($token, $path);

        // Token is single-use.
        $this->expectException(InvalidArgumentException::class);
        $this->store->consume($token, $path);
    }

    public function testConsumeRejectsUnknownOrEmptyToken(): void {
        $path = $this->createTempFile("a,b\n1,2\n");

        $this->expectException(InvalidArgumentException::class);
        $this->store->consume('nonexistent-token', $path);
    }

    public function testConsumeRejectsDifferentFilePath(): void {
        $pathA = $this->createTempFile("a,b\n1,2\n");
        $pathB = $this->createTempFile("a,b\n1,2\n");

        $token = $this->store->issue($pathA);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('does not match this file');
        $this->store->consume($token, $pathB);
    }

    public function testConsumeRejectsModifiedFileContent(): void {
        $path = $this->createTempFile("a,b\n1,2\n");
        $token = $this->store->issue($path);

        file_put_contents($path, "a,b\n1,3\n");

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('does not match this file');
        $this->store->consume($token, $path);
    }

    private function createTempFile(string $content): string {
        $path = tempnam(sys_get_temp_dir(), 'token_store_test_');
        self::assertIsString($path);
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }
}
