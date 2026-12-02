<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Unit;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'base_preparation')]
class BasePreparation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150, unique: true)]
    private string $name = '';

    /** Yield of one batch, in the batch unit. */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 3)]
    private string $batchQty = '0.000';

    #[ORM\Column(enumType: Unit::class)]
    private Unit $batchUnit = Unit::G;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /** @var Collection<int, PreparationItem> */
    #[ORM\OneToMany(mappedBy: 'preparation', targetEntity: PreparationItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    /** @var Collection<int, DishPreparation> */
    #[ORM\OneToMany(mappedBy: 'preparation', targetEntity: DishPreparation::class)]
    private Collection $dishUsages;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->dishUsages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getBatchQty(): string
    {
        return $this->batchQty;
    }

    public function setBatchQty(string $batchQty): static
    {
        $this->batchQty = $batchQty;

        return $this;
    }

    public function getBatchUnit(): Unit
    {
        return $this->batchUnit;
    }

    public function setBatchUnit(Unit $batchUnit): static
    {
        $this->batchUnit = $batchUnit;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    /** @return Collection<int, PreparationItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(PreparationItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setPreparation($this);
        }

        return $this;
    }

    public function removeItem(PreparationItem $item): static
    {
        if ($this->items->removeElement($item) && $item->getPreparation() === $this) {
            $item->setPreparation(null);
        }

        return $this;
    }

    /** @return Collection<int, DishPreparation> */
    public function getDishUsages(): Collection
    {
        return $this->dishUsages;
    }
}
