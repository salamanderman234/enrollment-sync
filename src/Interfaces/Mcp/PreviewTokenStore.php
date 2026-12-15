<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Mcp;

use InvalidArgumentException;

final class PreviewTokenStore {
    /**
     * Map of issued token => ['hash' => sha256, 'path' => realpath]
     *
     * @var array<string, array{hash: string, path: string}>
     */
    private array $tokens = [];

    public function issue(string $filePath): string {
        $hash = $this->computeFileHash($filePath);
        $realPath = realpath($filePath) ?: $filePath;

        $token = bin2hex(random_bytes(16));
        $this->tokens[$token] = [
            'hash' => $hash,
            'path' => $realPath,
        ];

        return $token;
    }

    public function consume(string $token, string $filePath): void {
        $trimmed = trim($token);
        if ($trimmed === '' || !isset($this->tokens[$trimmed])) {
            throw new InvalidArgumentException(
                'Refused to apply import: a valid preview_token from preview_import is required.',
            );
        }

        $issued = $this->tokens[$trimmed];
        $currentHash = $this->computeFileHash($filePath);
        $currentRealPath = realpath($filePath) ?: $filePath;

        if ($issued['hash'] !== $currentHash || $issued['path'] !== $currentRealPath) {
            throw new InvalidArgumentException(
                'Refused to apply import: preview_token does not match this file (file changed or different path).',
            );
        }

        unset($this->tokens[$trimmed]);
    }

    private function computeFileHash(string $filePath): string {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new InvalidArgumentException(sprintf('CSV file not found or unreadable: %s', $filePath));
        }

        $hash = hash_file('sha256', $filePath);
        if ($hash === false) {
            throw new InvalidArgumentException(sprintf('Failed to hash CSV file: %s', $filePath));
        }

        return $hash;
    }
}
