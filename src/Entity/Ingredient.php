<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Unit;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ingredient')]
class Ingredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150, unique: true)]
    private string $name = '';

    #[ORM\Column(enumType: Unit::class)]
    private Unit $baseUnit = Unit::G;

    /** Stock always stored in the base unit. */
    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3)]
    private string $stockQty = '0.000';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 3)]
    private string $alertThreshold = '0.000';

    /** Current purchase price in cents per base unit. */
    #[ORM\Column]
    private int $purchasePriceCents = 0;

    #[ORM\Column(length: 13, nullable: true, unique: true)]
    private ?string $barcode = null;

    /** @var list<string>|null Allergen tags synced from Open Food Facts. */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $offAllergens = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $offSyncedAt = null;

    #[ORM\ManyToOne(inversedBy: 'ingredients')]
    private ?Supplier $supplier = null;

    /** @var Collection<int, RecipeItem> */
    #[ORM\OneToMany(mappedBy: 'ingredient', targetEntity: RecipeItem::class)]
    private Collection $recipeItems;

    /** @var Collection<int, PreparationItem> */
    #[ORM\OneToMany(mappedBy: 'ingredient', targetEntity: PreparationItem::class)]
    private Collection $preparationItems;

    /** @var Collection<int, InventoryLine> */
    #[ORM\OneToMany(mappedBy: 'ingredient', targetEntity: InventoryLine::class)]
    private Collection $inventoryLines;

    /** @var Collection<int, StockMovement> */
    #[ORM\OneToMany(mappedBy: 'ingredient', targetEntity: StockMovement::class)]
    private Collection $stockMovements;

    public function __construct()
    {
        $this->recipeItems = new ArrayCollection();
        $this->preparationItems = new ArrayCollection();
        $this->inventoryLines = new ArrayCollection();
        $this->stockMovements = new ArrayCollection();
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

    public function getBaseUnit(): Unit
    {
        return $this->baseUnit;
    }

    public function setBaseUnit(Unit $baseUnit): static
    {
        $this->baseUnit = $baseUnit;

        return $this;
    }

    public function getStockQty(): string
    {
        return $this->stockQty;
    }

    public function setStockQty(string $stockQty): static
    {
        $this->stockQty = $stockQty;

        return $this;
    }

    public function getAlertThreshold(): string
    {
        return $this->alertThreshold;
    }

    public function setAlertThreshold(string $alertThreshold): static
    {
        $this->alertThreshold = $alertThreshold;

        return $this;
    }

    public function isLowStock(): bool
    {
        return (float) $this->stockQty <= (float) $this->alertThreshold;
    }

    public function getPurchasePriceCents(): int
    {
        return $this->purchasePriceCents;
    }

    public function setPurchasePriceCents(int $purchasePriceCents): static
    {
        $this->purchasePriceCents = $purchasePriceCents;

        return $this;
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(?string $barcode): static
    {
        $this->barcode = $barcode;

        return $this;
    }

    /** @return list<string>|null */
    public function getOffAllergens(): ?array
    {
        return $this->offAllergens;
    }

    /** @param list<string>|null $offAllergens */
    public function setOffAllergens(?array $offAllergens): static
    {
        $this->offAllergens = $offAllergens;

        return $this;
    }

    public function getOffSyncedAt(): ?\DateTimeImmutable
    {
        return $this->offSyncedAt;
    }

    public function setOffSyncedAt(?\DateTimeImmutable $offSyncedAt): static
    {
        $this->offSyncedAt = $offSyncedAt;

        return $this;
    }

    public function getSupplier(): ?Supplier
    {
        return $this->supplier;
    }

    public function setSupplier(?Supplier $supplier): static
    {
        $this->supplier = $supplier;

        return $this;
    }

    /** @return Collection<int, RecipeItem> */
    public function getRecipeItems(): Collection
    {
        return $this->recipeItems;
    }

    /** @return Collection<int, PreparationItem> */
    public function getPreparationItems(): Collection
    {
        return $this->preparationItems;
    }

    /** @return Collection<int, InventoryLine> */
    public function getInventoryLines(): Collection
    {
        return $this->inventoryLines;
    }

    /** @return Collection<int, StockMovement> */
    public function getStockMovements(): Collection
    {
        return $this->stockMovements;
    }
}
