<?php

declare(strict_types=1);

namespace App\Shared\Enums;

enum AuditAction: string
{
    case Create = 'CREATE';
    case Update = 'UPDATE';
    case Delete = 'DELETE';
    case Submit = 'SUBMIT';
    case Approve = 'APPROVE';
    case Reject = 'REJECT';
    case Deny = 'DENY';
}
