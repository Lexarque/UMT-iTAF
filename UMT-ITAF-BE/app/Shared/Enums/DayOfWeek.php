<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum DayOfWeek: string
{
    case Sun = 'SUN';
    case Mon = 'MON';
    case Tue = 'TUE';
    case Wed = 'WED';
    case Thu = 'THU';
    case Fri = 'FRI';
    case Sat = 'SAT';

    public function isWeekend(): bool
    {
        return $this === self::Fri || $this === self::Sat;
    }
}
