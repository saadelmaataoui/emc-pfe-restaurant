<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\Unit;

final class UnitConverter
{
    public function convert(float $quantity, Unit $from, Unit $to): float
    {
        if ($from->family() !== $to->family()) {
            throw new \InvalidArgumentException(sprintf(
                'Cannot convert %s (%s family) to %s (%s family): incompatible unit families.',
                $from->value,
                $from->family(),
                $to->value,
                $to->family(),
            ));
        }

        return $quantity * $from->toBaseFactor() / $to->toBaseFactor();
    }

    /**
     * Base units: g for mass, ml for volume, piece for unit.
     */
    public function toBaseUnit(float $quantity, Unit $from): float
    {
        return $quantity * $from->toBaseFactor();
    }
}
