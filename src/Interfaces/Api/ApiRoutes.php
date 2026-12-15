<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api;

use EnrolmentSync\Interfaces\Api\Controllers\DataController;
use EnrolmentSync\Lib\Router;
use EnrolmentSync\Services\DataService;

final class ApiRoutes {
	private string $prefix = "api";

	public function __construct( Router $router, DataService $service ) {
		$router->register("/{$this->prefix}/data", new DataController( $service ));
	}
}
