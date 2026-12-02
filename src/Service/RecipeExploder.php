<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Ingredient;

/**
 * Resolves a dish portion into base-unit ingredient needs, exploding base
 * preparations proportionally to their batch yield. Shared by the stock
 * decrementer and the availability checker so both agree on recipe math.
 */
final class RecipeExploder
{
    public function __construct(private UnitConverter $converter)
    {
    }

    /**
     * @return array<int, array{ingredient: Ingredient, qty: float}> keyed by ingredient id
     */
    public function explodeDish(Dish $dish): array
    {
        $needs = [];

        foreach ($dish->getRecipeItems() as $line) {
            $this->addNeed($needs, $line->getIngredient(), (float) $line->getQuantity(), $line->getUnit());
        }

        foreach ($dish->getDishPreparations() as $usage) {
            $prep = $usage->getPreparation();
            $batchQty = (float) $prep->getBatchQty();
            if ($batchQty <= 0) {
                throw new \LogicException(sprintf('Preparation "%s" has no batch yield.', $prep->getName()));
            }
            // Same-family enforced here: ml of a g-batch is a data error, never guessed.
            $usedInBatchUnit = $this->converter->convert(
                (float) $usage->getQuantity(),
                $usage->getUnit(),
                $prep->getBatchUnit(),
            );
            $factor = $usedInBatchUnit / $batchQty;

            foreach ($prep->getItems() as $prepLine) {
                $this->addNeed(
                    $needs,
                    $prepLine->getIngredient(),
                    (float) $prepLine->getQuantity() * $factor,
                    $prepLine->getUnit(),
                );
            }
        }

        return $needs;
    }

    /**
     * @param array<int, array{ingredient: Ingredient, qty: float}> $needs
     */
    private function addNeed(array &$needs, ?Ingredient $ingredient, float $quantity, \App\Enum\Unit $unit): void
    {
        if (null === $ingredient || null === $ingredient->getId()) {
            throw new \LogicException('Recipe lines must reference a persisted ingredient.');
        }

        $id = $ingredient->getId();
        $needs[$id] ??= ['ingredient' => $ingredient, 'qty' => 0.0];
        $needs[$id]['qty'] += $this->converter->toBaseUnit($quantity, $unit);
    }
}
