<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Order lifecycle: OPEN (being taken) -> SENT_KITCHEN -> PARTIALLY_SERVED
 * -> SERVED -> PAID. CANCELLED is terminal from any non-PAID status.
 */
enum OrderStatus: string
{
    case OPEN = 'open';
    case SENT_KITCHEN = 'sent_kitchen';
    case PARTIALLY_SERVED = 'partially_served';
    case SERVED = 'served';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';
}
