<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Unit;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'dish_preparation')]
class DishPreparation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Quantity of preparation in the authoring unit, per dish portion. */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 3)]
    private string $quantity = '0.000';

    #[ORM\Column(enumType: Unit::class)]
    private Unit $unit = Unit::G;

    #[ORM\ManyToOne(inversedBy: 'dishPreparations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Dish $dish = null;

    #[ORM\ManyToOne(inversedBy: 'dishUsages')]
    #[ORM\JoinColumn(nullable: false)]
    private ?BasePreparation $preparation = null;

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

    public function getDish(): ?Dish
    {
        return $this->dish;
    }

    public function setDish(?Dish $dish): static
    {
        $this->dish = $dish;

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
}
