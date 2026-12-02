<?php

declare(strict_types=1);

namespace App\Exception;

use App\Entity\Ingredient;

final class InsufficientStockException extends \RuntimeException
{
    public function __construct(
        private readonly Ingredient $ingredient,
        private readonly float $requiredQty,
    ) {
        parent::__construct(sprintf(
            'Insufficient stock for "%s": need %.3f %s, have %s.',
            $ingredient->getName(),
            $requiredQty,
            $ingredient->getBaseUnit()->value,
            $ingredient->getStockQty(),
        ));
    }

    public function getIngredient(): Ingredient
    {
        return $this->ingredient;
    }

    public function getRequiredQty(): float
    {
        return $this->requiredQty;
    }
}
