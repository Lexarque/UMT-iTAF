<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum ComponentType: string
{
    case All = 'ALL';
    case Lecture = 'LECTURE';
    case Tutorial = 'TUTORIAL';
    case Lab = 'LAB';
    case Fieldwork = 'FIELDWORK';
}
