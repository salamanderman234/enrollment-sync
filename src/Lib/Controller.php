<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

use EnrolmentSync\Services\DataService;

abstract class Controller {
	protected DataService $services;

	public function __construct( DataService $services ) {
		$this->services = $services;
	}

    public function handle(Request $request): JsonResponse {
		return new JsonResponse(array());
	}
}
