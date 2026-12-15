<?php

declare(strict_types=1);

namespace EnrolmentSync\Services;

use EnrolmentSync\Repositories\Repository;

final class DataService {
	private Repository $repository;

	public function __construct( Repository $repository ) {
		$this->repository = $repository;
	}

	public function getData( int $page = 1 ): array {
		$limit  = 50;
		$offset = $page * $limit - $limit;

		return $this->repository->getData( $limit, $offset );
	}
}
