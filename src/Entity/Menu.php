<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'menu')]
class Menu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    /** Fixed formula price in cents. */
    #[ORM\Column]
    private int $priceCents = 0;

    #[ORM\Column]
    private bool $isActive = true;

    /** @var Collection<int, MenuComponent> */
    #[ORM\OneToMany(mappedBy: 'menu', targetEntity: MenuComponent::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $components;

    public function __construct()
    {
        $this->components = new ArrayCollection();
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function setPriceCents(int $priceCents): static
    {
        $this->priceCents = $priceCents;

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

    /** @return Collection<int, MenuComponent> */
    public function getComponents(): Collection
    {
        return $this->components;
    }

    public function addComponent(MenuComponent $component): static
    {
        if (!$this->components->contains($component)) {
            $this->components->add($component);
            $component->setMenu($this);
        }

        return $this;
    }

    public function removeComponent(MenuComponent $component): static
    {
        if ($this->components->removeElement($component) && $component->getMenu() === $this) {
            $component->setMenu(null);
        }

        return $this;
    }
}
