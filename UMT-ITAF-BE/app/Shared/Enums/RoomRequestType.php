<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum RoomRequestType: string
{
    case Booking = 'BOOKING';
    case Swap = 'SWAP';
}
