<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum EmploymentType: string
{
    case FullTime = 'FULL_TIME';
    case PartTime = 'PART_TIME';
}
