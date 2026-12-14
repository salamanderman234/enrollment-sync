<?php

declare(strict_types=1);

namespace EnrolmentSync\Domain;

enum EnrolmentRole: string
{
    case Student = 'student';
    case Teacher = 'teacher';
    case Assistant = 'assistant';
}
