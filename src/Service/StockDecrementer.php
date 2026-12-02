<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\OrderItem;
use App\Entity\StockMovement;
use App\Enum\MovementType;
use App\Enum\OrderItemStatus;
use App\Exception\InsufficientStockException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class StockDecrementer
{
    private const EPSILON = 1e-9;

    public function __construct(
        private EntityManagerInterface $em,
        private RecipeExploder $exploder,
    ) {
    }

    /**
     * Decrements ingredient stocks for a SERVED item. Idempotent: items with
     * decrementedAt set are skipped. Menu parents fan out to their children.
     *
     * @throws InsufficientStockException when any ingredient is short (nothing is persisted)
     */
    public function decrementForOrderItem(OrderItem $orderItem): void
    {
        if (null !== $orderItem->getDecrementedAt()) {
            return;
        }

        if (OrderItemStatus::SERVED !== $orderItem->getStatus()) {
            throw new \LogicException('Only SERVED order items can decrement stock.');
        }

        $this->em->wrapInTransaction(function () use ($orderItem): void {
            $now = new \DateTimeImmutable();

            if (\count($orderItem->getChildren()) > 0) {
                foreach ($orderItem->getChildren() as $child) {
                    $this->decrementSingle($child, $now);
                }
            } else {
                $this->decrementSingle($orderItem, $now);
            }

            $orderItem->setDecrementedAt($now);
            $this->em->flush();
        });
    }

    private function decrementSingle(OrderItem $item, \DateTimeImmutable $now): void
    {
        $dish = $item->getDish();
        if (null === $dish) {
            return;
        }

        $needs = $this->exploder->explodeDish($dish);
        if ([] === $needs) {
            $item->setDecrementedAt($now);

            return;
        }

        // Pessimistic locks, id-sorted to avoid deadlocks between concurrent servings.
        $ids = array_keys($needs);
        sort($ids);
        $locked = [];
        foreach ($ids as $id) {
            $locked[$id] = $this->em->find(Ingredient::class, $id, LockMode::PESSIMISTIC_WRITE);
        }

        // Check everything before writing anything: all-or-nothing.
        foreach ($needs as $id => $need) {
            $qty = $need['qty'] * $item->getQty();
            if ((float) $locked[$id]->getStockQty() + self::EPSILON < $qty) {
                throw new InsufficientStockException($locked[$id], $qty);
            }
        }

        foreach ($needs as $id => $need) {
            $qty = $need['qty'] * $item->getQty();
            $ingredient = $locked[$id];
            $ingredient->setStockQty($this->formatDecimal((float) $ingredient->getStockQty() - $qty));

            $this->em->persist((new StockMovement())
                ->setType(MovementType::OUT_SERVICE)
                ->setIngredient($ingredient)
                ->setQtyBase($this->formatDecimal(-$qty))
                ->setUnitCostCents($ingredient->getPurchasePriceCents())
                ->setOrderItem($item));
        }

        $item->setDecrementedAt($now);
    }

    private function formatDecimal(float $value): string
    {
        if (abs($value) < 0.0000005) {
            $value = 0.0; // avoid "-0.000" artifacts
        }

        return number_format($value, 3, '.', '');
    }
}
