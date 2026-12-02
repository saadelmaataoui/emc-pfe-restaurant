<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_line')]
class InventoryLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Stock value snapshotted when the inventory opened, in base unit. */
    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3)]
    private string $theoreticalQty = '0.000';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $countedQty = null;

    /** countedQty - theoreticalQty, computed at validation. */
    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $variance = null;

    /** Unit cost snapshot in cents per base unit, for variance valorization. */
    #[ORM\Column]
    private int $unitCostCents = 0;

    #[ORM\ManyToOne(inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?PhysicalInventory $inventory = null;

    #[ORM\ManyToOne(inversedBy: 'inventoryLines')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ingredient $ingredient = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTheoreticalQty(): string
    {
        return $this->theoreticalQty;
    }

    public function setTheoreticalQty(string $theoreticalQty): static
    {
        $this->theoreticalQty = $theoreticalQty;

        return $this;
    }

    public function getCountedQty(): ?string
    {
        return $this->countedQty;
    }

    public function setCountedQty(?string $countedQty): static
    {
        $this->countedQty = $countedQty;

        return $this;
    }

    public function getVariance(): ?string
    {
        return $this->variance;
    }

    public function setVariance(?string $variance): static
    {
        $this->variance = $variance;

        return $this;
    }

    public function getUnitCostCents(): int
    {
        return $this->unitCostCents;
    }

    public function setUnitCostCents(int $unitCostCents): static
    {
        $this->unitCostCents = $unitCostCents;

        return $this;
    }

    public function getInventory(): ?PhysicalInventory
    {
        return $this->inventory;
    }

    public function setInventory(?PhysicalInventory $inventory): static
    {
        $this->inventory = $inventory;

        return $this;
    }

    public function getIngredient(): ?Ingredient
    {
        return $this->ingredient;
    }

    public function setIngredient(?Ingredient $ingredient): static
    {
        $this->ingredient = $ingredient;

        return $this;
    }
}
