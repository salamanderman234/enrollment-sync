<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

use InvalidArgumentException;
use JsonException;

final readonly class Request
{
    /**
     * @param array<string, string> $query
     * @param array<string, mixed> $body
     * @param array<string, UploadedFile> $files
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $body = [],
        public array $files = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper(is_string($_SERVER['REQUEST_METHOD'] ?? null) ? $_SERVER['REQUEST_METHOD'] : 'GET');
        $rawUri = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/';
        $parsedPath = parse_url($rawUri, PHP_URL_PATH);
        $path = is_string($parsedPath) ? $parsedPath : '/';

        /** @var array<string, string> $query */
        $query = array_filter(
            $_GET,
            static fn (mixed $value): bool => is_string($value),
        );

        $body = self::parseJsonBody();
        $files = self::parseFiles($_FILES);

        return new self(
            method: $method,
            path: $path,
            query: $query,
            body: $body,
            files: $files,
        );
    }

    public function query(string $key, ?string $default = null): ?string
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function file(string $key): ?UploadedFile
    {
        return $this->files[$key] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function parseJsonBody(): array
    {
        $contentType = is_string($_SERVER['CONTENT_TYPE'] ?? null) ? $_SERVER['CONTENT_TYPE'] : '';
        if (!str_contains(strtolower($contentType), 'application/json')) {
            return [];
        }

        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('Invalid JSON request body: ' . $e->getMessage(), 0, $e);
        }

        if (!is_array($decoded)) {
            throw new InvalidArgumentException('JSON request body must be an object or array.');
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $rawFiles
     * @return array<string, UploadedFile>
     */
    private static function parseFiles(array $rawFiles): array
    {
        $files = [];

        foreach ($rawFiles as $key => $info) {
            if (!is_array($info) || !isset($info['name'], $info['tmp_name'], $info['error'], $info['size'])) {
                continue;
            }

            if (!is_string($info['name']) || !is_string($info['tmp_name'])) {
                continue;
            }

            $files[$key] = new UploadedFile(
                name: $info['name'],
                type: is_string($info['type'] ?? null) ? $info['type'] : '',
                tmpPath: $info['tmp_name'],
                error: (int) $info['error'],
                size: (int) $info['size'],
            );
        }

        return $files;
    }
}
