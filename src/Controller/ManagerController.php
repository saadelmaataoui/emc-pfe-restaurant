<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Entity\PhysicalInventory;
use App\Entity\User;
use App\Enum\MovementType;
use App\Enum\OrderItemStatus;
use App\Enum\Unit;
use App\Service\AllergenSyncService;
use App\Service\AvailabilityChecker;
use App\Service\CostCalculator;
use App\Service\PhysicalInventoryService;
use App\Service\StockManager;
use App\Service\UnitConverter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MANAGER')]
#[Route('/manager', name: 'app_manager_')]
final class ManagerController extends AbstractController
{
    #[Route('', name: 'dashboard')]
    public function dashboard(EntityManagerInterface $em, CostCalculator $costs): Response
    {
        $dishes = $em->getRepository(Dish::class)->findBy(['isActive' => true], ['name' => 'ASC']);
        $margins = [];
        foreach ($dishes as $dish) {
            $cost = $costs->calculateDishCostCents($dish);
            $price = $dish->getPriceSellCents();
            $margins[] = [
                'dish' => $dish, 'cost' => $cost, 'margin' => $price - $cost,
                'rate' => $price > 0 ? ($price - $cost) / $price * 100 : 0,
            ];
        }
        usort($margins, fn ($a, $b) => $b['margin'] <=> $a['margin']);

        $top = $em->createQuery(
            'SELECT d.name AS name, SUM(i.qty) AS total FROM App\Entity\OrderItem i
             JOIN i.dish d WHERE i.status = :s GROUP BY d.id ORDER BY total DESC'
        )->setParameter('s', OrderItemStatus::SERVED)->setMaxResults(10)->getResult();

        $lowStock = $em->createQuery(
            'SELECT i FROM App\Entity\Ingredient i WHERE i.stockQty <= i.alertThreshold ORDER BY i.name ASC'
        )->getResult();

        $waste = $em->createQuery(
            'SELECT m.type AS type, COUNT(m.id) AS count, SUM(ABS(m.qtyBase) * m.unitCostCents) AS cents
             FROM App\Entity\StockMovement m
             WHERE m.type IN (:types) GROUP BY m.type'
        )->setParameter('types', [MovementType::OUT_LOSS, MovementType::OUT_EXPIRED, MovementType::OUT_BREAKAGE, MovementType::OUT_ERROR])
         ->getResult();

        return $this->render('manager/dashboard.html.twig', [
            'margins' => $margins, 'top' => $top, 'lowStock' => $lowStock, 'waste' => $waste,
        ]);
    }

    #[Route('/stock', name: 'stock')]
    public function stock(EntityManagerInterface $em): Response
    {
        return $this->render('manager/stock.html.twig', [
            'ingredients' => $em->getRepository(Ingredient::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/stock/purchase', name: 'purchase')]
    public function purchase(Request $request, EntityManagerInterface $em, StockManager $stock, UnitConverter $converter, AvailabilityChecker $availability): Response
    {
        $ingredients = $em->getRepository(Ingredient::class)->findBy([], ['name' => 'ASC']);
        if ($request->isMethod('POST')) {
            try {
                $ingredient = $em->find(Ingredient::class, (int) $request->request->get('ingredient'));
                $qty = (float) str_replace(',', '.', (string) $request->request->get('qty', '0'));
                $unit = Unit::from((string) $request->request->get('unit', ''));
                $totalMad = (float) str_replace(',', '.', (string) $request->request->get('total', '0'));
                if (null === $ingredient || $qty <= 0 || $totalMad < 0) {
                    throw new \InvalidArgumentException('Saisie invalide.');
                }
                $qtyBase = $converter->toBaseUnit($qty, $unit);
                $stock->registerPurchase($ingredient, $qtyBase, (int) round($totalMad * 100 / $qtyBase), $this->user());
                $availability->refreshDishesUsing($ingredient);
                $this->addFlash('success', 'Achat enregistré, prix d’achat mis à jour.');
                return $this->redirectToRoute('app_manager_stock');
            } catch (\Throwable $e) {
                // Redirect (never render): the EM may be closed after a rolled-back transaction.
                $this->addFlash('error', $e->getMessage());
                return $this->redirectToRoute('app_manager_purchase');
            }
        }

        return $this->render('manager/purchase.html.twig', ['ingredients' => $ingredients, 'units' => Unit::cases()]);
    }

    #[Route('/stock/loss', name: 'loss')]
    public function loss(Request $request, EntityManagerInterface $em, StockManager $stock, UnitConverter $converter, AvailabilityChecker $availability): Response
    {
        $ingredients = $em->getRepository(Ingredient::class)->findBy([], ['name' => 'ASC']);
        $types = [MovementType::OUT_LOSS, MovementType::OUT_EXPIRED, MovementType::OUT_BREAKAGE, MovementType::OUT_ERROR];
        if ($request->isMethod('POST')) {
            try {
                $ingredient = $em->find(Ingredient::class, (int) $request->request->get('ingredient'));
                $qty = (float) str_replace(',', '.', (string) $request->request->get('qty', '0'));
                $unit = Unit::from((string) $request->request->get('unit', ''));
                $type = MovementType::from((string) $request->request->get('type', ''));
                $reason = trim((string) $request->request->get('reason', ''));
                if (null === $ingredient || $qty <= 0) {
                    throw new \InvalidArgumentException('Saisie invalide.');
                }
                $stock->registerLoss($ingredient, $converter->toBaseUnit($qty, $unit), $type, $reason, $this->user());
                $availability->refreshDishesUsing($ingredient);
                $this->addFlash('success', 'Perte enregistrée.');
                return $this->redirectToRoute('app_manager_stock');
            } catch (\Throwable $e) {
                // Redirect (never render): the EM may be closed after a rolled-back transaction.
                $this->addFlash('error', $e->getMessage());
                return $this->redirectToRoute('app_manager_loss');
            }
        }

        return $this->render('manager/loss.html.twig', ['ingredients' => $ingredients, 'units' => Unit::cases(), 'types' => $types]);
    }

    #[Route('/inventory', name: 'inventory')]
    public function inventory(EntityManagerInterface $em): Response
    {
        return $this->render('manager/inventory_index.html.twig', [
            'inventories' => $em->getRepository(PhysicalInventory::class)->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/inventory/new', name: 'inventory_new', methods: ['POST'])]
    public function inventoryNew(Request $request, PhysicalInventoryService $service): Response
    {
        $inventory = $service->openInventory($this->user(), trim((string) $request->request->get('note', '')) ?: null);
        $this->addFlash('success', sprintf('Inventaire #%d ouvert (%d lignes).', $inventory->getId(), \count($inventory->getLines())));

        return $this->redirectToRoute('app_manager_inventory_show', ['id' => $inventory->getId()]);
    }

    #[Route('/inventory/{id}', name: 'inventory_show', requirements: ['id' => '\d+'])]
    public function inventoryShow(PhysicalInventory $inventory): Response
    {
        return $this->render('manager/inventory_show.html.twig', ['inventory' => $inventory]);
    }

    #[Route('/inventory/{id}/count', name: 'inventory_count', methods: ['POST'])]
    public function inventoryCount(PhysicalInventory $inventory, Request $request, PhysicalInventoryService $service): Response
    {
        try {
            $service->saveCounts($inventory, (array) $request->request->all('counted'));
            $this->addFlash('success', 'Comptages enregistrés.');
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_manager_inventory_show', ['id' => $inventory->getId()]);
    }

    #[Route('/inventory/{id}/validate', name: 'inventory_validate', methods: ['POST'])]
    public function inventoryValidate(PhysicalInventory $inventory, PhysicalInventoryService $service, EntityManagerInterface $em, AvailabilityChecker $availability): Response
    {
        try {
            $result = $service->validate($inventory);
            foreach ($em->getRepository(Dish::class)->findBy(['isActive' => true]) as $dish) {
                $availability->updateDishAvailability($dish);
            }
            $em->flush();
            $this->addFlash('success', sprintf(
                'Inventaire validé. Écart total : %s MAD.',
                number_format($result['totalCents'] / 100, 2),
            ));
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_manager_inventory_show', ['id' => $inventory->getId()]);
    }

    #[Route('/dishes', name: 'dishes')]
    public function dishes(EntityManagerInterface $em, CostCalculator $costs): Response
    {
        $rows = [];
        foreach ($em->getRepository(Dish::class)->findBy([], ['name' => 'ASC']) as $dish) {
            $cost = $costs->calculateDishCostCents($dish);
            $rows[] = ['dish' => $dish, 'cost' => $cost, 'margin' => $dish->getPriceSellCents() - $cost];
        }

        return $this->render('manager/dishes.html.twig', ['rows' => $rows]);
    }

    #[Route('/dishes/{id}/toggle', name: 'dish_toggle', methods: ['POST'])]
    public function dishToggle(Dish $dish, EntityManagerInterface $em, AvailabilityChecker $availability): Response
    {
        $dish->setIsActive(!$dish->isActive());
        $availability->updateDishAvailability($dish);
        $em->flush();
        $this->addFlash('success', sprintf('« %s » %s.', $dish->getName(), $dish->isActive() ? 'activé' : 'désactivé'));

        return $this->redirectToRoute('app_manager_dishes');
    }

    #[Route('/dishes/sync-allergens', name: 'sync_allergens', methods: ['POST'])]
    public function syncAllergens(AllergenSyncService $sync): Response
    {
        $summary = $sync->syncAll();
        $this->addFlash('success', sprintf(
            'Allergènes : %d résolus, %d introuvables, %d erreurs, %d sans code-barres.',
            $summary['resolved'], $summary['missing'], $summary['errors'], $summary['skipped'],
        ));

        return $this->redirectToRoute('app_manager_dishes');
    }

    #[Route('/menus', name: 'menus')]
    public function menus(EntityManagerInterface $em): Response
    {
        return $this->render('manager/menus.html.twig', [
            'menus' => $em->getRepository(Menu::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/menus/{id}/toggle', name: 'menu_toggle', methods: ['POST'])]
    public function menuToggle(Menu $menu, EntityManagerInterface $em): Response
    {
        $menu->setIsActive(!$menu->isActive());
        $em->flush();
        $this->addFlash('success', sprintf('« %s » %s.', $menu->getName(), $menu->isActive() ? 'activé' : 'désactivé'));

        return $this->redirectToRoute('app_manager_menus');
    }

    private function user(): User
    {
        /** @var User $user */
        $user = $this->getUser();

        return $user;
    }
}
