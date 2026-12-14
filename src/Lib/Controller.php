<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

abstract class Controller
{
    abstract public function handle(Request $request): JsonResponse;
}
