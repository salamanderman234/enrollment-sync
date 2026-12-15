<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

use Throwable;

final class Router {
    private const array HTTP_METHODS = ['get', 'post', 'put', 'patch', 'delete'];

    /**
     * @var array<string, array<string, callable(Request): Response>>
     */
    private array $routes = [];

    /**
     * @param callable(Request): Response $handler
     */
    public function add(string $method, string $path, callable $handler): void {
        $this->routes[strtoupper($method)][$path] = $handler;
    }

    public function register(string $path, object $controller): void {
        foreach (self::HTTP_METHODS as $method) {
            if (is_callable([$controller, $method])) {
                $this->routes[strtoupper($method)][$path] = $controller->$method(...);
            }
        }
    }

    public function dispatch(Request $request): Response {
        $handler = $this->routes[$request->method][$request->path] ?? null;

        if ($handler === null) {
            return new JsonResponse(['error' => 'Not Found'], 404);
        }

        try {
            return $handler($request);
        } catch (Throwable $e) {
            return new JsonResponse(
                [
                    'error' => 'Internal Server Error',
                    'message' => $e->getMessage(),
                ],
                500,
            );
        }
    }
}
