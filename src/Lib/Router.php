<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

use Throwable;

final class Router
{
    /**
     * @var array<string, array<string, callable(Request): JsonResponse>>
     */
    private array $routes = [];

    /**
     * @param callable(Request): JsonResponse|Controller $handler
     */
    public function add(string $method, string $path, callable|Controller $handler): void
    {
        $this->routes[strtoupper($method)][$path] = is_callable($handler)
            ? $handler
            : $handler->handle(...);
    }

	public function register(string $path, object $controller): void {
		$methods = array( 'Get', 'Post', 'Put', 'Patch', 'Delete' );

		foreach( $methods as $method ) {
			if ( method_exists( $controller, $method ) ) {
				$this->routes[strtoupper($method)][$path] = $controller->$method(...);
			}
		}
	}

    public function dispatch(Request $request): JsonResponse
    {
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
