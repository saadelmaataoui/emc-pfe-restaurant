<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Dish;
use App\Entity\Menu;
use App\Entity\OrderItem;
use App\Entity\RestaurantOrder;
use App\Entity\User;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class OrderFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [DishFixtures::class, MenuFixtures::class, UserFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $dishes = [
            'harira', 'salade-marocaine', 'briouates-poulet', 'zaalouk', 'tagine-poulet-citron',
            'tagine-agneau-legumes', 'couscous-royal', 'brochettes-mixtes', 'kefta-oeuf',
            'daurade-chermoula', 'pastilla-mer', 'sardines-grillees', 'crevettes-pilpil',
            'pizza-margherita', 'pizza-mer', 'spaghetti-bolognaise', 'spaghetti-mer',
            'crepe-nutella', 'mousse-chocolat', 'salade-oranges', 'riz-au-lait', 'tarte-pommes', 'the-menthe',
        ];
        $servers = [UserFixtures::REF_SERVER, UserFixtures::REF_SERVER_2];
        $now = new \DateTimeImmutable();
        $seq = 0;

        // ---- 30 past orders over the last 7 days: 24 PAID, 4 SERVED, 2 CANCELLED ----
        for ($i = 0; $i < 30; ++$i) {
            $day = 1 + ($i % 7);
            $hour = 0 === $i % 2 ? 12 + ($i % 3) : 19 + ($i % 3);
            $createdAt = $now->modify(sprintf('-%d days', $day))->setTime($hour, 5 * ($i % 12));

            $status = match (true) {
                28 === $i || 29 === $i => OrderStatus::CANCELLED,
                $i % 7 >= 3 && $i % 7 <= 6 && $i > 20 => OrderStatus::SERVED,
                default => OrderStatus::PAID,
            };

            $order = (new RestaurantOrder())
                ->setNumber(sprintf('CMD-2026-%04d', ++$seq))
                ->setTableNumber(1 + ($i % 15))
                ->setStatus($status)
                ->setCreatedAt($createdAt)
                ->setServer($this->getReference($servers[$i % 2], User::class));

            if (OrderStatus::PAID === $status) {
                $order->setClosedAt($createdAt->modify('+95 minutes'));
            }

            $itemCount = 1 + ($i % 4);
            for ($k = 0; $k < $itemCount; ++$k) {
                // Every 5th order takes a menu formula instead of a dish for its first line.
                if (0 === $k && 0 === $i % 5) {
                    $this->addMenuLine($order, 0 === $i % 10 ? 'menu-royal' : 'menu-dejeuner', $status, $createdAt);
                    continue;
                }
                $dish = $this->getReference('dish-'.$dishes[($i * 3 + $k * 5) % \count($dishes)], Dish::class);
                $this->addDishLine($order, $dish, 1 + (($i + $k) % 2), $status, $createdAt);
            }

            $manager->persist($order);
        }

        // ---- 3 live orders for the demo service ----
        $live = [
            [5, OrderStatus::OPEN, OrderItemStatus::PENDING, ['tagine-poulet-citron', 'harira', 'the-menthe']],
            [8, OrderStatus::SENT_KITCHEN, OrderItemStatus::IN_PREPARATION, ['pizza-mer', 'salade-marocaine']],
            [12, OrderStatus::PARTIALLY_SERVED, OrderItemStatus::IN_PREPARATION, ['couscous-royal', 'crepe-nutella']],
        ];
        foreach ($live as [$table, $orderStatus, $itemStatus, $slugs]) {
            $order = (new RestaurantOrder())
                ->setNumber(sprintf('CMD-2026-%04d', ++$seq))
                ->setTableNumber($table)
                ->setStatus($orderStatus)
                ->setCreatedAt($now->modify('-25 minutes'))
                ->setServer($this->getReference(UserFixtures::REF_SERVER, User::class));

            foreach ($slugs as $j => $slug) {
                $item = $this->addDishLine($order, $this->getReference('dish-'.$slug, Dish::class), 1, $orderStatus, $now);
                // Oldest line of the partially-served order is already served.
                if (12 === $table && 0 === $j) {
                    $item->setStatus(OrderItemStatus::SERVED)->setDecrementedAt($now->modify('-10 minutes'));
                } else {
                    $item->setStatus($itemStatus);
                }
            }

            $manager->persist($order);
        }

        $manager->flush();
    }

    private function addDishLine(RestaurantOrder $order, Dish $dish, int $qty, OrderStatus $orderStatus, \DateTimeImmutable $createdAt): OrderItem
    {
        $item = (new OrderItem())
            ->setDish($dish)
            ->setQty($qty)
            ->setUnitPriceCents($dish->getPriceSellCents())
            // Seed estimate (32% food cost). Runtime snapshots come from CostCalculator (Slice 2).
            ->setUnitCostCents((int) round($dish->getPriceSellCents() * 0.32));

        $this->applyHistoricStatus($item, $orderStatus, $createdAt);
        $order->addItem($item);

        return $item;
    }

    private function addMenuLine(RestaurantOrder $order, string $menuRef, OrderStatus $orderStatus, \DateTimeImmutable $createdAt): void
    {
        /** @var Menu $menu */
        $menu = $this->getReference($menuRef, Menu::class);
        $parent = (new OrderItem())
            ->setMenu($menu)
            ->setQty(1)
            ->setUnitPriceCents($menu->getPriceCents())
            ->setUnitCostCents((int) round($menu->getPriceCents() * 0.32));

        $this->applyHistoricStatus($parent, $orderStatus, $createdAt);
        $order->addItem($parent);

        // Chosen dishes: first eligible dish of each course (parent carries the price).
        $chosen = [];
        foreach ($menu->getComponents() as $component) {
            $chosen[$component->getCourse()->value] ??= $component->getDish();
        }
        foreach ($chosen as $dish) {
            $child = (new OrderItem())
                ->setDish($dish)
                ->setQty(1)
                ->setUnitPriceCents(0)
                ->setUnitCostCents((int) round($dish->getPriceSellCents() * 0.32));
            $this->applyHistoricStatus($child, $orderStatus, $createdAt);
            $child->setOrderRef($order);
            $parent->addChild($child);
        }
    }

    private function applyHistoricStatus(OrderItem $item, OrderStatus $orderStatus, \DateTimeImmutable $createdAt): void
    {
        match ($orderStatus) {
            OrderStatus::PAID, OrderStatus::SERVED => $item
                ->setStatus(OrderItemStatus::SERVED)
                ->setDecrementedAt($createdAt->modify('+40 minutes')),
            OrderStatus::CANCELLED => $item->setStatus(OrderItemStatus::CANCELLED),
            default => $item->setStatus(OrderItemStatus::PENDING),
        };
    }
}
