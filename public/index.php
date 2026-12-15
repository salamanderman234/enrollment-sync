<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use EnrolmentSync\Bootstrap;
use EnrolmentSync\Interfaces\Api\ApiRoutes;
use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Request;
use EnrolmentSync\Lib\Router;

$app = Bootstrap::create();

$router = new Router();
new ApiRoutes($router, $app);

try {
    $request = Request::fromGlobals();
} catch (InvalidArgumentException $e) {
    (new JsonResponse(['error' => $e->getMessage()], 400))->send();
    exit;
}

$router->dispatch($request)->send();
