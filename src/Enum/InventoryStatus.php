<?php

declare(strict_types=1);

namespace App\Enum;

enum InventoryStatus: string
{
    case DRAFT = 'draft';
    case VALIDATED = 'validated';
}
