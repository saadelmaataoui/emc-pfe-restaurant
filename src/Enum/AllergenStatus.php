<?php

declare(strict_types=1);

namespace App\Enum;

enum AllergenStatus: string
{
    case VERIFIED = 'verified';
    case PARTIAL = 'partial';
    case UNKNOWN = 'unknown';
}
