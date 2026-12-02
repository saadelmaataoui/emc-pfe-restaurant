<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Dish;

/**
 * Live food cost in cents, from current purchase prices.
 * Used for margin dashboards and order-time cost snapshots.
 */
final class CostCalculator
{
    public function __construct(private RecipeExploder $exploder)
    {
    }

    public function calculateDishCostCents(Dish $dish): int
    {
        $total = 0.0;
        foreach ($this->exploder->explodeDish($dish) as $need) {
            $total += $need['qty'] * $need['ingredient']->getPurchasePriceCents();
        }

        return (int) round($total);
    }

    /** @param Dish[] $chosenDishes */
    public function calculateMenuCostCents(array $chosenDishes): int
    {
        $total = 0;
        foreach ($chosenDishes as $dish) {
            $total += $this->calculateDishCostCents($dish);
        }

        return $total;
    }
}
