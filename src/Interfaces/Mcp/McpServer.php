<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Mcp;

use InvalidArgumentException;
use JsonException;
use Throwable;

final class McpServer {
    private const string PROTOCOL_VERSION = '2024-11-05';

    /**
     * @var array<string, McpTool>
     */
    private array $tools = [];

    /**
     * @param list<McpTool> $tools
     */
    public function __construct(array $tools) {
        foreach ($tools as $tool) {
            $this->tools[$tool->name()] = $tool;
        }
    }

    /**
     * @param resource $stdin
     * @param resource $stdout
     */
    public function run(mixed $stdin = STDIN, mixed $stdout = STDOUT): void {
        while (($line = fgets($stdin)) !== false) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            try {
                /** @var mixed $message */
                $message = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $this->writeError($stdout, null, -32700, 'Parse error: ' . $e->getMessage());
                continue;
            }

            if (!is_array($message) || !isset($message['method']) || !is_string($message['method'])) {
                $this->writeError($stdout, null, -32600, 'Invalid JSON-RPC request.');
                continue;
            }

            $id = $message['id'] ?? null;
            $hasId = array_key_exists('id', $message);
            $method = $message['method'];
            /** @var array<string, mixed> $params */
            $params = isset($message['params']) && is_array($message['params']) ? $message['params'] : [];

            $response = $this->handleRequest($method, $params);

            if (!$hasId) {
                continue;
            }

            if (isset($response['error'])) {
                $this->writeError(
                    $stdout,
                    is_int($id) || is_string($id) ? $id : null,
                    (int) $response['error']['code'],
                    (string) $response['error']['message'],
                );
                continue;
            }

            $this->writeResult(
                $stdout,
                is_int($id) || is_string($id) ? $id : null,
                $response['result'] ?? [],
            );
        }
    }

    /**
     * @param array<string, mixed> $params
     * @return array{result?: mixed, error?: array{code: int, message: string}}
     */
    public function handleRequest(string $method, array $params = []): array {
        return match ($method) {
            'initialize' => [
                'result' => [
                    'protocolVersion' => self::PROTOCOL_VERSION,
                    'capabilities' => [
                        'tools' => (object) [],
                    ],
                    'serverInfo' => [
                        'name' => 'enrolment-sync-mcp',
                        'version' => '1.0.0',
                    ],
                ],
            ],
            'ping' => ['result' => (object) []],
            'tools/list' => [
                'result' => [
                    'tools' => array_values(
                        array_map(
                            static fn (McpTool $tool): array => $tool->definition(),
                            $this->tools,
                        ),
                    ),
                ],
            ],
            'tools/call' => ['result' => $this->callTool($params)],
            default => [
                'error' => [
                    'code' => -32601,
                    'message' => sprintf('Method not found: %s', $method),
                ],
            ],
        };
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function callTool(array $params): array {
        $name = isset($params['name']) && is_string($params['name']) ? $params['name'] : '';
        /** @var array<string, mixed> $arguments */
        $arguments = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : [];

        try {
            $tool = $this->tools[$name] ?? null;
            if ($tool === null) {
                throw new InvalidArgumentException(sprintf('Unknown tool: %s', $name));
            }

            $payload = $tool->execute($arguments);

            return [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode($payload, JSON_THROW_ON_ERROR),
                    ],
                ],
                'isError' => false,
            ];
        } catch (Throwable $e) {
            return [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode(['error' => $e->getMessage()], JSON_THROW_ON_ERROR),
                    ],
                ],
                'isError' => true,
            ];
        }
    }

    /**
     * @param resource $stdout
     */
    private function writeResult(mixed $stdout, int|string|null $id, mixed $result): void {
        $payload = [
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ];

        fwrite($stdout, json_encode($payload, JSON_THROW_ON_ERROR) . "\n");
        fflush($stdout);
    }

    /**
     * @param resource $stdout
     */
    private function writeError(mixed $stdout, int|string|null $id, int $code, string $message): void {
        $payload = [
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];

        fwrite($stdout, json_encode($payload, JSON_THROW_ON_ERROR) . "\n");
        fflush($stdout);
    }
}
