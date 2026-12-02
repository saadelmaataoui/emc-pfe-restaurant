<?php

declare(strict_types=1);

namespace App\Enum;

enum OrderItemStatus: string
{
    case PENDING = 'pending';
    case IN_PREPARATION = 'in_preparation';
    case SERVED = 'served';
    case CANCELLED = 'cancelled';
}
