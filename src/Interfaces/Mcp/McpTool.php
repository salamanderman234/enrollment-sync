<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Mcp;

interface McpTool {
    public function name(): string;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array;

    /**
     * @param array<string, mixed> $arguments
     * @return array<string, mixed>
     */
    public function execute(array $arguments): array;
}
