<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum SchemeStatus: string
{
    case Active = 'ACTIVE';
    case PendingApproval = 'PENDING_APPROVAL';
    case ForForecast = 'FOR_FORECAST';
    case Archived = 'ARCHIVED';
}
