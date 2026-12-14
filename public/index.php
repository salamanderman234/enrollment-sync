<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use EnrolmentSync\Api\ApiRoutes;
use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Request;
use EnrolmentSync\Lib\Router;

$router     = new Router();
$api_routes = new ApiRoutes( $router );

try {
    $request = Request::fromGlobals();
} catch (InvalidArgumentException $e) {
    (new JsonResponse(['error' => $e->getMessage()], 400))->send();
    exit;
}

$router->dispatch($request)->send();
