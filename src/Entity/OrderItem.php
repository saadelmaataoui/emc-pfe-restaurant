<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\OrderItemStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'order_item')]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $qty = 1;

    /** Selling price snapshot in cents (dish price or menu price on parent). */
    #[ORM\Column]
    private int $unitPriceCents = 0;

    /** Cost snapshot in cents at serving time. */
    #[ORM\Column]
    private int $unitCostCents = 0;

    #[ORM\Column(enumType: OrderItemStatus::class)]
    private OrderItemStatus $status = OrderItemStatus::PENDING;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $decrementedAt = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'order_ref_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?RestaurantOrder $orderRef = null;

    #[ORM\ManyToOne(inversedBy: 'orderItems')]
    private ?Dish $dish = null;

    #[ORM\ManyToOne]
    private ?Menu $menu = null;

    /** Parent menu line; children are the chosen dishes (zero price, kitchen tickets). */
    #[ORM\ManyToOne(inversedBy: 'children')]
    #[ORM\JoinColumn(name: 'parent_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private ?OrderItem $parent = null;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: OrderItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $children;

    public function __construct()
    {
        $this->children = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQty(): int
    {
        return $this->qty;
    }

    public function setQty(int $qty): static
    {
        $this->qty = $qty;

        return $this;
    }

    public function getUnitPriceCents(): int
    {
        return $this->unitPriceCents;
    }

    public function setUnitPriceCents(int $unitPriceCents): static
    {
        $this->unitPriceCents = $unitPriceCents;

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

    public function getStatus(): OrderItemStatus
    {
        return $this->status;
    }

    public function setStatus(OrderItemStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getDecrementedAt(): ?\DateTimeImmutable
    {
        return $this->decrementedAt;
    }

    public function setDecrementedAt(?\DateTimeImmutable $decrementedAt): static
    {
        $this->decrementedAt = $decrementedAt;

        return $this;
    }

    public function getOrderRef(): ?RestaurantOrder
    {
        return $this->orderRef;
    }

    public function setOrderRef(?RestaurantOrder $orderRef): static
    {
        $this->orderRef = $orderRef;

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

    public function getMenu(): ?Menu
    {
        return $this->menu;
    }

    public function setMenu(?Menu $menu): static
    {
        $this->menu = $menu;

        return $this;
    }

    public function getParent(): ?OrderItem
    {
        return $this->parent;
    }

    public function setParent(?OrderItem $parent): static
    {
        $this->parent = $parent;

        return $this;
    }

    /** @return Collection<int, OrderItem> */
    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function addChild(OrderItem $child): static
    {
        if (!$this->children->contains($child)) {
            $this->children->add($child);
            $child->setParent($this);
        }

        return $this;
    }

    public function removeChild(OrderItem $child): static
    {
        if ($this->children->removeElement($child) && $child->getParent() === $this) {
            $child->setParent(null);
        }

        return $this;
    }
}
