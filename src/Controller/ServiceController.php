<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Dish;
use App\Entity\Menu;
use App\Entity\OrderItem;
use App\Entity\RestaurantOrder;
use App\Entity\User;
use App\Enum\Course;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Service\AvailabilityChecker;
use App\Service\CostCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SERVER')]
#[Route('/service', name: 'app_service_')]
final class ServiceController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(EntityManagerInterface $em): Response
    {
        $orders = $em->getRepository(RestaurantOrder::class)->findBy(
            ['status' => [OrderStatus::OPEN, OrderStatus::SENT_KITCHEN, OrderStatus::PARTIALLY_SERVED, OrderStatus::SERVED]],
            ['createdAt' => 'DESC'],
        );

        return $this->render('service/index.html.twig', ['orders' => $orders]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em, AvailabilityChecker $availability, CostCalculator $costs): Response
    {
        $dishes = $em->getRepository(Dish::class)->findBy(['isActive' => true], ['name' => 'ASC']);
        $menus = $em->getRepository(Menu::class)->findBy(['isActive' => true], ['name' => 'ASC']);
        $slots = [];
        foreach ($menus as $menu) {
            foreach ($menu->getComponents() as $component) {
                $slots[$menu->getId()][$component->getCourse()->value][] = $component->getDish();
            }
        }

        if (!$request->isMethod('POST')) {
            return $this->render('service/new.html.twig', [
                'dishes' => $dishes, 'menus' => $menus, 'slots' => $slots, 'courses' => Course::cases(),
            ]);
        }

        $table = (int) $request->request->get('table', 0);
        if ($table <= 0) {
            $this->addFlash('error', 'Numéro de table invalide.');
            return $this->redirectToRoute('app_service_new');
        }

        /** @var User $server */
        $server = $this->getUser();
        $order = (new RestaurantOrder())
            ->setNumber('CMD-'.(new \DateTimeImmutable())->format('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(2))))
            ->setTableNumber($table)
            ->setStatus(OrderStatus::OPEN)
            ->setServer($server);

        foreach ((array) $request->request->all('dish') as $dishId => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) {
                continue;
            }
            $dish = $em->find(Dish::class, (int) $dishId);
            if (null === $dish || !$dish->isActive()) {
                continue;
            }
            if ($availability->calculateMaxPortions($dish) < $qty) {
                $this->addFlash('error', sprintf('« %s » : stock insuffisant pour %d portion(s).', $dish->getName(), $qty));
                return $this->redirectToRoute('app_service_new');
            }
            $order->addItem((new OrderItem())
                ->setDish($dish)->setQty($qty)
                ->setUnitPriceCents($dish->getPriceSellCents())
                ->setUnitCostCents($costs->calculateDishCostCents($dish))
                ->setStatus(OrderItemStatus::PENDING));
        }

        foreach ((array) $request->request->all('menu') as $menuId => $row) {
            $qty = (int) ($row['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $menu = $em->find(Menu::class, (int) $menuId);
            if (null === $menu || !$menu->isActive()) {
                continue;
            }
            $eligible = [];
            foreach ($menu->getComponents() as $component) {
                $eligible[$component->getCourse()->value][$component->getDish()->getId()] = $component->getDish();
            }
            $chosen = [];
            foreach ($eligible as $course => $dishesById) {
                $dishId = (int) (($row['choice'][$course] ?? 0));
                if (!isset($dishesById[$dishId])) {
                    $this->addFlash('error', sprintf('Choix invalide pour « %s » (%s).', $menu->getName(), $course));
                    return $this->redirectToRoute('app_service_new');
                }
                $chosen[] = $dishesById[$dishId];
            }
            foreach ($chosen as $dish) {
                if ($availability->calculateMaxPortions($dish) < $qty) {
                    $this->addFlash('error', sprintf('« %s » : stock insuffisant.', $dish->getName()));
                    return $this->redirectToRoute('app_service_new');
                }
            }
            $parent = (new OrderItem())
                ->setMenu($menu)->setQty($qty)
                ->setUnitPriceCents($menu->getPriceCents())
                ->setUnitCostCents($costs->calculateMenuCostCents($chosen))
                ->setStatus(OrderItemStatus::PENDING);
            $order->addItem($parent);
            foreach ($chosen as $dish) {
                $child = (new OrderItem())
                    ->setDish($dish)->setQty($qty)
                    ->setUnitPriceCents(0)
                    ->setUnitCostCents($costs->calculateDishCostCents($dish))
                    ->setStatus(OrderItemStatus::PENDING);
                $child->setOrderRef($order);
                $parent->addChild($child);
            }
        }

        if (0 === \count($order->getItems())) {
            $this->addFlash('error', 'Ajoutez au moins un plat ou une formule.');
            return $this->redirectToRoute('app_service_new');
        }

        $em->persist($order);
        $em->flush();
        $this->addFlash('success', sprintf('Commande %s créée (table %d).', $order->getNumber(), $table));

        return $this->redirectToRoute('app_service_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(RestaurantOrder $order): Response
    {
        $total = 0;
        foreach ($order->getItems() as $item) {
            if (null === $item->getParent()) {
                $total += $item->getUnitPriceCents() * $item->getQty();
            }
        }

        return $this->render('service/show.html.twig', ['order' => $order, 'total' => $total]);
    }

    #[Route('/{id}/send', name: 'send', methods: ['POST'])]
    public function send(RestaurantOrder $order, EntityManagerInterface $em): Response
    {
        if (OrderStatus::OPEN !== $order->getStatus()) {
            $this->addFlash('error', 'Seule une commande ouverte peut partir en cuisine.');
        } else {
            $order->setStatus(OrderStatus::SENT_KITCHEN);
            $em->flush();
            $this->addFlash('success', 'Commande envoyée en cuisine.');
        }

        return $this->redirectToRoute('app_service_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/pay', name: 'pay', methods: ['POST'])]
    public function pay(RestaurantOrder $order, EntityManagerInterface $em): Response
    {
        if (OrderStatus::SERVED !== $order->getStatus()) {
            $this->addFlash('error', 'La commande doit être entièrement servie avant encaissement.');
        } else {
            $order->setStatus(OrderStatus::PAID)->setClosedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Commande encaissée.');
        }

        return $this->redirectToRoute('app_service_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'])]
    public function cancel(RestaurantOrder $order, EntityManagerInterface $em): Response
    {
        if (\in_array($order->getStatus(), [OrderStatus::PAID, OrderStatus::CANCELLED], true)) {
            $this->addFlash('error', 'Cette commande ne peut plus être annulée.');
        } else {
            foreach ($order->getItems() as $item) {
                if (OrderItemStatus::SERVED !== $item->getStatus()) {
                    $item->setStatus(OrderItemStatus::CANCELLED);
                }
            }
            $order->setStatus(OrderStatus::CANCELLED)->setClosedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('warning', 'Commande annulée (les plats déjà servis restent facturés).');
        }

        return $this->redirectToRoute('app_service_show', ['id' => $order->getId()]);
    }
}
