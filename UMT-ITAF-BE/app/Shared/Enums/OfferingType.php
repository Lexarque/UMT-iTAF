<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum OfferingType: string
{
    case Open = 'OPEN';
    case Close = 'CLOSE';
}
