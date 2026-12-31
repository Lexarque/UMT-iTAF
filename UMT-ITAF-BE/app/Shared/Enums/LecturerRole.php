<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum LecturerRole: string
{
    case Coordinator = 'COORDINATOR';
    case Instructor = 'INSTRUCTOR';
}
