<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Enum\MovementType;
use App\Exception\InsufficientStockException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class StockManager
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function registerPurchase(Ingredient $ingredient, float $qtyBase, int $unitCostCents, ?User $user = null): void
    {
        if ($qtyBase <= 0) {
            throw new \InvalidArgumentException('Purchase quantity must be positive.');
        }
        if ($unitCostCents < 0) {
            throw new \InvalidArgumentException('Unit cost cannot be negative.');
        }

        $this->em->wrapInTransaction(function () use ($ingredient, $qtyBase, $unitCostCents, $user): void {
            $locked = $this->em->find(Ingredient::class, $ingredient->getId(), LockMode::PESSIMISTIC_WRITE);
            $locked->setStockQty($this->format((float) $locked->getStockQty() + $qtyBase));
            $locked->setPurchasePriceCents($unitCostCents);
            $this->em->persist((new StockMovement())
                ->setType(MovementType::IN)
                ->setIngredient($locked)
                ->setQtyBase($this->format($qtyBase))
                ->setUnitCostCents($unitCostCents)
                ->setCreatedBy($user));
            $this->em->flush();
        });
    }

    public function registerLoss(Ingredient $ingredient, float $qtyBase, MovementType $type, string $reason, ?User $user = null): void
    {
        if (!\in_array($type, [MovementType::OUT_LOSS, MovementType::OUT_EXPIRED, MovementType::OUT_BREAKAGE, MovementType::OUT_ERROR], true)) {
            throw new \InvalidArgumentException('Not a loss movement type.');
        }
        if ($qtyBase <= 0) {
            throw new \InvalidArgumentException('Loss quantity must be positive.');
        }
        if ('' === trim($reason)) {
            throw new \InvalidArgumentException('A loss reason is required.');
        }

        $this->em->wrapInTransaction(function () use ($ingredient, $qtyBase, $type, $reason, $user): void {
            $locked = $this->em->find(Ingredient::class, $ingredient->getId(), LockMode::PESSIMISTIC_WRITE);
            if ((float) $locked->getStockQty() + 1e-9 < $qtyBase) {
                throw new InsufficientStockException($locked, $qtyBase);
            }
            $locked->setStockQty($this->format((float) $locked->getStockQty() - $qtyBase));
            $this->em->persist((new StockMovement())
                ->setType($type)
                ->setIngredient($locked)
                ->setQtyBase($this->format(-$qtyBase))
                ->setUnitCostCents($locked->getPurchasePriceCents())
                ->setReason($reason)
                ->setCreatedBy($user));
            $this->em->flush();
        });
    }

    private function format(float $value): string
    {
        if (abs($value) < 0.0000005) {
            $value = 0.0;
        }

        return number_format($value, 3, '.', '');
    }
}
