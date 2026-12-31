<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum AccreditationLevel: string
{
    case Full = 'FULL';
    case Provisional = 'PROVISIONAL';
    case Screening = 'SCREENING';
    case Development = 'DEVELOPMENT';
}
