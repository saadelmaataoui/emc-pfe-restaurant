<?php

declare(strict_types=1);

namespace App\Enum;

enum MovementType: string
{
    case IN = 'in';
    case OUT_SERVICE = 'out_service';
    case OUT_LOSS = 'out_loss';
    case OUT_EXPIRED = 'out_expired';
    case OUT_BREAKAGE = 'out_breakage';
    case OUT_ERROR = 'out_error';
    case ADJUSTMENT_POSITIVE = 'adjustment_positive';
    case ADJUSTMENT_NEGATIVE = 'adjustment_negative';
}
