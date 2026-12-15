<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use EnrolmentSync\Interfaces\Api\ApiRoutes;
use EnrolmentSync\Config\DatabaseConfig;
use EnrolmentSync\Database\Connection;
use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Request;
use EnrolmentSync\Lib\Router;
use EnrolmentSync\Repositories\Repository;
use EnrolmentSync\Services\DataService;

$connection = Connection::create( DatabaseConfig::fromEnvironment() );
$repository = new Repository( $connection );

$data_service = new DataService( $repository );

$router = new Router();
new ApiRoutes( $router, $data_service );

try {
    $request = Request::fromGlobals();
} catch (InvalidArgumentException $e) {
    (new JsonResponse(['error' => $e->getMessage()], 400))->send();
    exit;
}

$router->dispatch($request)->send();
