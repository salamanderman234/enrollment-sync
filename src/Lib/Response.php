<?php

declare(strict_types=1);

namespace EnrolmentSync\Lib;

interface Response {
    public function send(): void;
}
