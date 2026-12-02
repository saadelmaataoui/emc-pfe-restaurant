<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Unit;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'preparation_item')]
class PreparationItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Quantity in the authoring unit, per preparation batch. */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 3)]
    private string $quantity = '0.000';

    #[ORM\Column(enumType: Unit::class)]
    private Unit $unit = Unit::G;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?BasePreparation $preparation = null;

    #[ORM\ManyToOne(inversedBy: 'preparationItems')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ingredient $ingredient = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function setQuantity(string $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnit(): Unit
    {
        return $this->unit;
    }

    public function setUnit(Unit $unit): static
    {
        $this->unit = $unit;

        return $this;
    }

    public function getPreparation(): ?BasePreparation
    {
        return $this->preparation;
    }

    public function setPreparation(?BasePreparation $preparation): static
    {
        $this->preparation = $preparation;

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
