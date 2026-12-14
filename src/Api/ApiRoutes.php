<?php

declare(strict_types=1);

namespace EnrolmentSync\Api;

use EnrolmentSync\Lib\Router;

final class ApiRoutes {
	private string $prefix = "api";

	public function __construct( Router $router ) {
		$router->add( 'GET', "/{$this->prefix}/hi", new HiController() );
	}
}
