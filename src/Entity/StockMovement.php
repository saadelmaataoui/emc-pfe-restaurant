<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MovementType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'stock_movement')]
class StockMovement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: MovementType::class)]
    private MovementType $type = MovementType::IN;

    /** Quantity in the ingredient's base unit. Negative for outbound flows. */
    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3)]
    private string $qtyBase = '0.000';

    /** Purchase-price snapshot in cents per base unit (null when unknown). */
    #[ORM\Column(nullable: true)]
    private ?int $unitCostCents = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reason = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(inversedBy: 'stockMovements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ingredient $ingredient = null;

    #[ORM\ManyToOne]
    private ?User $createdBy = null;

    #[ORM\ManyToOne]
    private ?OrderItem $orderItem = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): MovementType
    {
        return $this->type;
    }

    public function setType(MovementType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getQtyBase(): string
    {
        return $this->qtyBase;
    }

    public function setQtyBase(string $qtyBase): static
    {
        $this->qtyBase = $qtyBase;

        return $this;
    }

    public function getUnitCostCents(): ?int
    {
        return $this->unitCostCents;
    }

    public function setUnitCostCents(?int $unitCostCents): static
    {
        $this->unitCostCents = $unitCostCents;

        return $this;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): static
    {
        $this->reason = $reason;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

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

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getOrderItem(): ?OrderItem
    {
        return $this->orderItem;
    }

    public function setOrderItem(?OrderItem $orderItem): static
    {
        $this->orderItem = $orderItem;

        return $this;
    }
}
