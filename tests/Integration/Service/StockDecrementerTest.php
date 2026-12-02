<?php

declare(strict_types=1);

namespace App\Tests\Integration\Service;

use App\DataFixtures\DishFixtures;
use App\DataFixtures\IngredientFixtures;
use App\DataFixtures\MenuFixtures;
use App\DataFixtures\OrderFixtures;
use App\DataFixtures\PreparationFixtures;
use App\DataFixtures\SupplierFixtures;
use App\DataFixtures\UserFixtures;
use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Entity\OrderItem;
use App\Entity\RestaurantOrder;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Enum\MovementType;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Exception\InsufficientStockException;
use App\Service\RecipeExploder;
use App\Service\StockDecrementer;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class StockDecrementerTest extends KernelTestCase
{
    private static EntityManagerInterface $em;
    private static int $orderSeq = 0;

    public static function setUpBeforeClass(): void
    {
        self::bootKernel();
        self::$em = static::getContainer()->get(EntityManagerInterface::class);

        // Fresh schema in the isolated test database (resto_test via dbname_suffix).
        $schemaTool = new SchemaTool(self::$em);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema(self::$em->getMetadataFactory()->getAllMetadata());

        $loader = new Loader();
        foreach ([
            new SupplierFixtures(),
            new UserFixtures(),
            new IngredientFixtures(),
            new PreparationFixtures(),
            new DishFixtures(),
            new MenuFixtures(),
            new OrderFixtures(),
        ] as $fixture) {
            $loader->addFixture($fixture);
        }
        (new ORMExecutor(self::$em))->execute($loader->getFixtures(), append: true);
    }

    protected function setUp(): void
    {
        self::bootKernel();
        self::$em = static::getContainer()->get(EntityManagerInterface::class);
        self::$em->getConnection()->beginTransaction();
        self::$em->clear();
    }

    protected function tearDown(): void
    {
        $connection = self::$em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        parent::tearDown();
    }

    public function testDecrementReducesStocksAndCreatesMovements(): void
    {
        $item = $this->freshServedItem('harira', 2);
        $needs = $this->exploder()->explodeDish($item->getDish());
        self::assertCount(9, $needs, 'harira spans 9 distinct ingredients');

        $before = [];
        foreach ($needs as $id => $need) {
            $before[$id] = (float) $need['ingredient']->getStockQty();
        }

        $this->decrementer()->decrementForOrderItem($item);

        foreach ($needs as $id => $need) {
            $ingredient = self::$em->find(Ingredient::class, $id);
            self::assertEqualsWithDelta(
                $before[$id] - $need['qty'] * 2,
                (float) $ingredient->getStockQty(),
                0.001,
                sprintf('stock of %s decremented by 2 portions', $ingredient->getName()),
            );
        }

        $movements = self::$em->getRepository(StockMovement::class)->findBy(['orderItem' => $item]);
        self::assertCount(9, $movements);
        foreach ($movements as $movement) {
            self::assertSame(MovementType::OUT_SERVICE, $movement->getType());
            self::assertLessThan(0.0, (float) $movement->getQtyBase());
            self::assertSame(
                $movement->getIngredient()->getPurchasePriceCents(),
                $movement->getUnitCostCents(),
                'movement snapshots current purchase price',
            );
        }

        self::assertNotNull($item->getDecrementedAt());
    }

    public function testDecrementIsIdempotent(): void
    {
        $item = $this->freshServedItem('the-menthe');
        $ingredient = self::$em->getRepository(Ingredient::class)->findOneBy(['name' => 'Thé vert']);
        $stockAfterFirst = null;

        $this->decrementer()->decrementForOrderItem($item);
        $stockAfterFirst = $ingredient->getStockQty();
        $movementsAfterFirst = \count(self::$em->getRepository(StockMovement::class)->findBy(['orderItem' => $item]));

        $this->decrementer()->decrementForOrderItem($item);

        self::$em->refresh($ingredient);
        self::assertSame($stockAfterFirst, $ingredient->getStockQty());
        self::assertCount(
            $movementsAfterFirst,
            self::$em->getRepository(StockMovement::class)->findBy(['orderItem' => $item]),
        );
    }

    public function testDecrementThrowsAndPersistsNothingWhenStockIsShort(): void
    {
        $tomato = self::$em->getRepository(Ingredient::class)->findOneBy(['name' => 'Tomate ronde']);
        $tomato->setStockQty('0.100'); // harira needs 120g
        $item = $this->freshServedItem('harira');

        $itemId = $item->getId();
        try {
            $this->decrementer()->decrementForOrderItem($item);
            self::fail('expected InsufficientStockException');
        } catch (InsufficientStockException $e) {
            self::assertSame('Tomate ronde', $e->getIngredient()->getName());
        }

        // wrapInTransaction rolls back AND closes the EM: reboot for a clean manager,
        // then verify from committed state that nothing was persisted.
        self::assertFalse(self::$em->isOpen());
        self::assertNull($item->getDecrementedAt());
        self::bootKernel();
        self::$em = static::getContainer()->get(EntityManagerInterface::class);

        self::assertSame([], self::$em->getRepository(StockMovement::class)->findBy(['orderItem' => $itemId]));
        $freshTomato = self::$em->getRepository(Ingredient::class)->findOneBy(['name' => 'Tomate ronde']);
        self::assertSame('15000.000', $freshTomato->getStockQty());
        self::assertGreaterThanOrEqual(0.0, (float) $freshTomato->getStockQty());
    }

    public function testExactStockDecrementsToZeroWithoutGoingNegative(): void
    {
        $tomato = self::$em->getRepository(Ingredient::class)->findOneBy(['name' => 'Tomate ronde']);
        $tomato->setStockQty('120.000'); // exactly one harira portion
        $item = $this->freshServedItem('harira');

        $this->decrementer()->decrementForOrderItem($item);

        self::assertSame('0.000', $tomato->getStockQty());
    }

    public function testDecrementRefusesNonServedItems(): void
    {
        $item = $this->freshServedItem('harira');
        $item->setStatus(OrderItemStatus::PENDING);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Only SERVED order items can decrement stock.');
        $this->decrementer()->decrementForOrderItem($item);
    }

    public function testMenuParentDecrementsEveryChildDish(): void
    {
        /** @var Menu $menu */
        $menu = self::$em->getRepository(Menu::class)->findOneBy(['name' => 'Formule Déjeuner']);
        $order = $this->freshOrder();
        $parent = (new OrderItem())
            ->setMenu($menu)
            ->setQty(1)
            ->setUnitPriceCents($menu->getPriceCents())
            ->setUnitCostCents(0)
            ->setStatus(OrderItemStatus::SERVED);
        $order->addItem($parent);

        $chosen = [];
        foreach ($menu->getComponents() as $component) {
            $chosen[$component->getCourse()->value] ??= $component->getDish();
        }
        self::assertCount(3, $chosen);
        foreach ($chosen as $dish) {
            $child = (new OrderItem())
                ->setDish($dish)
                ->setQty(1)
                ->setUnitPriceCents(0)
                ->setUnitCostCents(0)
                ->setStatus(OrderItemStatus::PENDING); // live-flow shape: parent serve drives children
            $child->setOrderRef($order);
            $parent->addChild($child);
        }
        self::$em->persist($order);
        self::$em->flush();

        $this->decrementer()->decrementForOrderItem($parent);

        self::assertNotNull($parent->getDecrementedAt());
        foreach ($parent->getChildren() as $child) {
            self::assertNotNull($child->getDecrementedAt());
            self::assertNotSame(
                [],
                self::$em->getRepository(StockMovement::class)->findBy(['orderItem' => $child]),
                sprintf('child %s produced movements', $child->getDish()->getName()),
            );
        }
    }

    private function freshServedItem(string $dishSlug, int $qty = 1): OrderItem
    {
        /** @var Dish $dish */
        $dish = self::$em->getRepository(Dish::class)->findOneBy(['slug' => $dishSlug]);
        $item = (new OrderItem())
            ->setDish($dish)
            ->setQty($qty)
            ->setUnitPriceCents($dish->getPriceSellCents())
            ->setUnitCostCents(0)
            ->setStatus(OrderItemStatus::SERVED);
        $this->freshOrder()->addItem($item);
        self::$em->persist($item->getOrderRef());
        self::$em->flush();

        return $item;
    }

    private function freshOrder(): RestaurantOrder
    {
        /** @var User $server */
        $server = self::$em->getRepository(User::class)->findOneBy(['email' => 'serveur@resto.ma']);

        return (new RestaurantOrder())
            ->setNumber(sprintf('TEST-%d-%d', getmypid(), ++self::$orderSeq))
            ->setTableNumber(99)
            ->setStatus(OrderStatus::SENT_KITCHEN)
            ->setServer($server);
    }

    private function decrementer(): StockDecrementer
    {
        return static::getContainer()->get(StockDecrementer::class);
    }

    private function exploder(): RecipeExploder
    {
        return static::getContainer()->get(RecipeExploder::class);
    }
}
