<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

final readonly class JsonResponse implements Response {
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public array $payload,
        public int $statusCode = 200,
    ) {
    }

    public function send(): void {
        http_response_code($this->statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->payload, JSON_THROW_ON_ERROR);
    }
}
