<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AllergenStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'dish')]
class Dish
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 160, unique: true)]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    /** Selling price in cents. */
    #[ORM\Column]
    private int $priceSellCents = 0;

    #[ORM\Column]
    private bool $isActive = true;

    /** Denormalized by AvailabilityChecker after stock changes. */
    #[ORM\Column]
    private bool $isAvailable = true;

    #[ORM\Column(enumType: AllergenStatus::class)]
    private AllergenStatus $allergenStatus = AllergenStatus::UNKNOWN;

    /** @var list<string>|null Rolled-up allergen tags from ingredients. */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $allergensCache = null;

    #[ORM\ManyToOne(inversedBy: 'dishes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Category $category = null;

    /** @var Collection<int, RecipeItem> */
    #[ORM\OneToMany(mappedBy: 'dish', targetEntity: RecipeItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $recipeItems;

    /** @var Collection<int, DishPreparation> */
    #[ORM\OneToMany(mappedBy: 'dish', targetEntity: DishPreparation::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $dishPreparations;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(mappedBy: 'dish', targetEntity: OrderItem::class)]
    private Collection $orderItems;

    public function __construct()
    {
        $this->recipeItems = new ArrayCollection();
        $this->dishPreparations = new ArrayCollection();
        $this->orderItems = new ArrayCollection();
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

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPriceSellCents(): int
    {
        return $this->priceSellCents;
    }

    public function setPriceSellCents(int $priceSellCents): static
    {
        $this->priceSellCents = $priceSellCents;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): static
    {
        $this->isAvailable = $isAvailable;

        return $this;
    }

    public function getAllergenStatus(): AllergenStatus
    {
        return $this->allergenStatus;
    }

    public function setAllergenStatus(AllergenStatus $allergenStatus): static
    {
        $this->allergenStatus = $allergenStatus;

        return $this;
    }

    /** @return list<string>|null */
    public function getAllergensCache(): ?array
    {
        return $this->allergensCache;
    }

    /** @param list<string>|null $allergensCache */
    public function setAllergensCache(?array $allergensCache): static
    {
        $this->allergensCache = $allergensCache;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    /** @return Collection<int, RecipeItem> */
    public function getRecipeItems(): Collection
    {
        return $this->recipeItems;
    }

    public function addRecipeItem(RecipeItem $recipeItem): static
    {
        if (!$this->recipeItems->contains($recipeItem)) {
            $this->recipeItems->add($recipeItem);
            $recipeItem->setDish($this);
        }

        return $this;
    }

    public function removeRecipeItem(RecipeItem $recipeItem): static
    {
        if ($this->recipeItems->removeElement($recipeItem) && $recipeItem->getDish() === $this) {
            $recipeItem->setDish(null);
        }

        return $this;
    }

    /** @return Collection<int, DishPreparation> */
    public function getDishPreparations(): Collection
    {
        return $this->dishPreparations;
    }

    public function addDishPreparation(DishPreparation $dishPreparation): static
    {
        if (!$this->dishPreparations->contains($dishPreparation)) {
            $this->dishPreparations->add($dishPreparation);
            $dishPreparation->setDish($this);
        }

        return $this;
    }

    public function removeDishPreparation(DishPreparation $dishPreparation): static
    {
        if ($this->dishPreparations->removeElement($dishPreparation) && $dishPreparation->getDish() === $this) {
            $dishPreparation->setDish(null);
        }

        return $this;
    }

    /** @return Collection<int, OrderItem> */
    public function getOrderItems(): Collection
    {
        return $this->orderItems;
    }
}
