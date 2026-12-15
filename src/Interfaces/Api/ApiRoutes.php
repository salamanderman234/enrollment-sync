<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api;

use EnrolmentSync\Bootstrap;
use EnrolmentSync\Interfaces\Api\Controllers\DataController;
use EnrolmentSync\Interfaces\Api\Controllers\ImportController;
use EnrolmentSync\Lib\JsonResponse;
use EnrolmentSync\Lib\Router;

final readonly class ApiRoutes {
    private const string PREFIX = '/api';

    public function __construct(
        private Router $router,
        private Bootstrap $app,
    ) {
        $this->registerRoutes();
    }

    private function registerRoutes(): void {
        $this->router->add('GET', self::PREFIX . '/health', static fn (): JsonResponse => new JsonResponse([
            'status' => 'ok',
        ]));

        $this->router->register(self::PREFIX . '/data', new DataController($this->app->enrolmentService));
        $this->router->register(self::PREFIX . '/import', new ImportController($this->app->importService));
    }
}
