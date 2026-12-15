<?php

declare(strict_types=1);

namespace EnrolmentSync\Domain;

enum EnrolmentStatus: string {
    case Active = 'active';
    case Suspended = 'suspended';
}
