<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Ingredient;
use Doctrine\ORM\EntityManagerInterface;

final class AvailabilityChecker
{
    public function __construct(
        private RecipeExploder $exploder,
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * How many full portions can be prepared from current stocks.
     * Dishes without recipe lines are unconstrained (PHP_INT_MAX).
     */
    public function calculateMaxPortions(Dish $dish): int
    {
        $needs = $this->exploder->explodeDish($dish);
        if ([] === $needs) {
            return \PHP_INT_MAX;
        }

        $max = \PHP_INT_MAX;
        foreach ($needs as $need) {
            if ($need['qty'] <= 0) {
                continue;
            }
            $portions = (int) floor(((float) $need['ingredient']->getStockQty() + 1e-9) / $need['qty']);
            $max = min($max, $portions);
            if ($max <= 0) {
                return 0;
            }
        }

        return $max;
    }

    /**
     * Refreshes the denormalized flag. Returns the new availability.
     */
    public function updateDishAvailability(Dish $dish): bool
    {
        $available = $dish->isActive() && $this->calculateMaxPortions($dish) >= 1;
        $dish->setIsAvailable($available);

        return $available;
    }

    /**
     * Refreshes every dish using the given ingredient (directly or via a
     * base preparation). Returns the number of dishes refreshed.
     */
    public function refreshDishesUsing(Ingredient $ingredient): int
    {
        $dishes = $this->em->createQuery(
            'SELECT DISTINCT d FROM App\Entity\Dish d
             LEFT JOIN d.recipeItems ri LEFT JOIN d.dishPreparations dp
             LEFT JOIN dp.preparation p LEFT JOIN p.items pi
             WHERE ri.ingredient = :ing OR pi.ingredient = :ing'
        )->setParameter('ing', $ingredient)->getResult();

        foreach ($dishes as $dish) {
            $this->updateDishAvailability($dish);
        }
        $this->em->flush();

        return \count($dishes);
    }
}
