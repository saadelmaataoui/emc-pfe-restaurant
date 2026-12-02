<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Dish;
use App\Entity\OrderItem;
use App\Entity\RestaurantOrder;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Exception\InsufficientStockException;
use App\Service\AvailabilityChecker;
use App\Service\StockDecrementer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_KITCHEN')]
#[Route('/kitchen', name: 'app_kitchen_')]
final class KitchenController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(EntityManagerInterface $em): Response
    {
        $items = $em->createQuery(
            'SELECT i, o FROM App\Entity\OrderItem i JOIN i.orderRef o
             WHERE o.status IN (:statuses) AND i.dish IS NOT NULL
             ORDER BY o.createdAt ASC'
        )->setParameter('statuses', [OrderStatus::SENT_KITCHEN, OrderStatus::PARTIALLY_SERVED, OrderStatus::SERVED])
          ->getResult();

        $pending = $prep = $served = [];
        foreach ($items as $item) {
            match ($item->getStatus()) {
                OrderItemStatus::PENDING => $pending[] = $item,
                OrderItemStatus::IN_PREPARATION => $prep[] = $item,
                OrderItemStatus::SERVED => $served[] = $item,
                default => null,
            };
        }

        return $this->render('kitchen/index.html.twig', [
            'pending' => $pending,
            'preparation' => $prep,
            'served' => \array_slice(array_reverse($served), 0, 12),
            'now' => new \DateTimeImmutable(),
        ]);
    }

    #[Route('/item/{id}/start', name: 'start', methods: ['POST'])]
    public function start(OrderItem $item, EntityManagerInterface $em): Response
    {
        if (OrderItemStatus::PENDING === $item->getStatus()) {
            $item->setStatus(OrderItemStatus::IN_PREPARATION);
            $em->flush();
        }

        return $this->redirectToRoute('app_kitchen_index');
    }

    #[Route('/item/{id}/serve', name: 'serve', methods: ['POST'])]
    public function serve(OrderItem $item, EntityManagerInterface $em, StockDecrementer $decrementer, AvailabilityChecker $availability): Response
    {
        if (!\in_array($item->getStatus(), [OrderItemStatus::PENDING, OrderItemStatus::IN_PREPARATION], true)) {
            return $this->redirectToRoute('app_kitchen_index');
        }

        $previous = $item->getStatus();
        $item->setStatus(OrderItemStatus::SERVED);
        try {
            $decrementer->decrementForOrderItem($item);
        } catch (InsufficientStockException $e) {
            $item->setStatus($previous); // nothing was flushed: safe in-memory revert
            $this->addFlash('error', sprintf(
                'Rupture : %s (il manque %.0f %s). Plat remis en attente.',
                $e->getIngredient()->getName(), $e->getRequiredQty(), $e->getIngredient()->getBaseUnit()->value,
            ));

            return $this->redirectToRoute('app_kitchen_index');
        }

        $this->refreshOrderStatus($item->getOrderRef(), $em);
        foreach ($em->getRepository(Dish::class)->findBy(['isActive' => true]) as $dish) {
            $availability->updateDishAvailability($dish);
        }
        $em->flush();

        return $this->redirectToRoute('app_kitchen_index');
    }

    private function refreshOrderStatus(RestaurantOrder $order, EntityManagerInterface $em): void
    {
        $leaf = array_filter(
            $order->getItems()->toArray(),
            fn (OrderItem $i) => null !== $i->getDish(),
        );
        if ([] === $leaf) {
            return;
        }
        $statuses = array_map(fn (OrderItem $i) => $i->getStatus(), $leaf);
        $served = \count(array_filter($statuses, fn ($s) => OrderItemStatus::SERVED === $s));

        if ($served === \count($leaf)) {
            $order->setStatus(OrderStatus::SERVED);
        } elseif ($served > 0) {
            $order->setStatus(OrderStatus::PARTIALLY_SERVED);
        }
        $em->flush();
    }
}
