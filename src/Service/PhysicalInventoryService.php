<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\InventoryLine;
use App\Entity\PhysicalInventory;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Enum\InventoryStatus;
use App\Enum\MovementType;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class PhysicalInventoryService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function openInventory(User $user, ?string $note = null): PhysicalInventory
    {
        $inventory = (new PhysicalInventory())->setCreatedBy($user)->setNote($note);

        foreach ($this->em->getRepository(Ingredient::class)->findAll() as $ingredient) {
            $inventory->addLine((new InventoryLine())
                ->setIngredient($ingredient)
                ->setTheoreticalQty($ingredient->getStockQty())
                ->setUnitCostCents($ingredient->getPurchasePriceCents()));
        }

        $this->em->persist($inventory);
        $this->em->flush();

        return $inventory;
    }

    /** @param array<int|string, string|null> $countedByLineId raw form values */
    public function saveCounts(PhysicalInventory $inventory, array $countedByLineId): void
    {
        $this->assertDraft($inventory);

        foreach ($inventory->getLines() as $line) {
            $raw = $countedByLineId[$line->getId()] ?? null;
            if (null === $raw || '' === trim((string) $raw)) {
                continue;
            }
            $line->setCountedQty($this->normalizeQty((string) $raw));
        }

        $this->em->flush();
    }

    /**
     * Applies variances atomically. Returns valorized lines + total in cents.
     *
     * @return array{lines: InventoryLine[], totalCents: int}
     */
    public function validate(PhysicalInventory $inventory): array
    {
        $this->assertDraft($inventory);
        foreach ($inventory->getLines() as $line) {
            if (null === $line->getCountedQty()) {
                throw new \LogicException('All lines must be counted before validation.');
            }
        }

        return $this->em->wrapInTransaction(function () use ($inventory): array {
            $total = 0;
            foreach ($inventory->getLines() as $line) {
                $locked = $this->em->find(Ingredient::class, $line->getIngredient()->getId(), LockMode::PESSIMISTIC_WRITE);
                $variance = (float) $line->getCountedQty() - (float) $line->getTheoreticalQty();
                $line->setVariance($this->format($variance));

                if (abs($variance) >= 0.0005) {
                    $this->em->persist((new StockMovement())
                        ->setType($variance > 0 ? MovementType::ADJUSTMENT_POSITIVE : MovementType::ADJUSTMENT_NEGATIVE)
                        ->setIngredient($locked)
                        ->setQtyBase($this->format($variance))
                        ->setUnitCostCents($line->getUnitCostCents())
                        ->setReason(sprintf('Inventaire #%d', $inventory->getId()))
                        ->setCreatedBy($inventory->getCreatedBy()));
                    $total += (int) round($variance * $line->getUnitCostCents());
                }

                $locked->setStockQty($this->format((float) $line->getCountedQty()));
            }

            $inventory->setStatus(InventoryStatus::VALIDATED)->setValidatedAt(new \DateTimeImmutable());
            $this->em->flush();

            return ['lines' => $inventory->getLines()->toArray(), 'totalCents' => $total];
        });
    }

    public function normalizeQty(string $raw): string
    {
        $value = str_replace(',', '.', trim($raw));
        if (!is_numeric($value) || (float) $value < 0) {
            throw new \InvalidArgumentException(sprintf('Invalid counted quantity: "%s".', $raw));
        }

        return $this->format((float) $value);
    }

    private function assertDraft(PhysicalInventory $inventory): void
    {
        if (InventoryStatus::DRAFT !== $inventory->getStatus()) {
            throw new \LogicException('Only DRAFT inventories can be modified.');
        }
    }

    private function format(float $value): string
    {
        if (abs($value) < 0.0000005) {
            $value = 0.0;
        }

        return number_format($value, 3, '.', '');
    }
}
