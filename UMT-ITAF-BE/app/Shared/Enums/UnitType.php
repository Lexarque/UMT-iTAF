<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum UnitType: string
{
    case Faculty = 'FACULTY';
    case Centre = 'CENTRE';
    case Admin = 'ADMIN';
    case Dept = 'DEPT';
}
