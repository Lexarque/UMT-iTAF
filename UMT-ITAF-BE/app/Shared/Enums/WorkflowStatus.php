<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum WorkflowStatus: string
{
    case Draft = 'DRAFT';
    case Submitted = 'SUBMITTED';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
}
