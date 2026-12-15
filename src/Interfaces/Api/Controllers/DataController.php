<?php

declare(strict_types=1);

namespace EnrolmentSync\Interfaces\Api\Controllers;

use EnrolmentSync\Lib\Controller;
use EnrolmentSync\Lib\Request;
use EnrolmentSync\Lib\JsonResponse;

final class DataController extends Controller {
	public function Get( Request $request ): JsonResponse {
		$page  = (int) $request->query( 'page', '1' );
		$datas = $this->services->getData( $page );

		return new JsonResponse([
            'data' => $datas,
        ]);
	}
}