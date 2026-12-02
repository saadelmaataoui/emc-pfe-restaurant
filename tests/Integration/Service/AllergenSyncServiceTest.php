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
use App\Entity\Category;
use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\RecipeItem;
use App\Enum\AllergenStatus;
use App\Enum\Unit;
use App\Service\AllergenSyncService;
use App\Service\OpenFoodFactsClient;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class AllergenSyncServiceTest extends KernelTestCase
{
    private static EntityManagerInterface $em;

    public static function setUpBeforeClass(): void
    {
        self::bootKernel();
        self::$em = static::getContainer()->get(EntityManagerInterface::class);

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

    public function testSyncIngredientResolved(): void
    {
        $nutella = $this->ingredient('Nutella');

        $outcome = $this->syncService()->syncIngredient($nutella);

        self::assertSame('resolved', $outcome);
        self::assertSame(['Lait', 'Fruits à coque', 'Soja'], $nutella->getOffAllergens());
        self::assertNotNull($nutella->getOffSyncedAt());
    }

    public function testSyncIngredientMissing(): void
    {
        $sucre = $this->ingredient('Sucre en poudre');

        $outcome = $this->syncService()->syncIngredient($sucre);

        self::assertSame('missing', $outcome);
        self::assertNull($sucre->getOffAllergens());
        self::assertNotNull($sucre->getOffSyncedAt());
    }

    public function testSyncIngredientSkippedWithoutBarcode(): void
    {
        $tomato = $this->ingredient('Tomate ronde');

        self::assertSame('skipped', $this->syncService()->syncIngredient($tomato));
        self::assertNull($tomato->getOffSyncedAt());
    }

    public function testRefreshDishTriState(): void
    {
        $sync = $this->syncService();
        $nutella = $this->ingredient('Nutella');
        $sucre = $this->ingredient('Sucre en poudre');
        $tomato = $this->ingredient('Tomate ronde');
        $sync->syncIngredient($nutella);
        $sync->syncIngredient($sucre);

        $verified = $this->freshDish('test-verified', [$nutella]);
        self::assertSame(AllergenStatus::VERIFIED, $sync->refreshDish($verified));
        self::assertSame(['Fruits à coque', 'Lait', 'Soja'], $verified->getAllergensCache());

        $partial = $this->freshDish('test-partial', [$nutella, $sucre]);
        self::assertSame(AllergenStatus::PARTIAL, $sync->refreshDish($partial));
        self::assertSame(['Fruits à coque', 'Lait', 'Soja'], $partial->getAllergensCache());

        $unknown = $this->freshDish('test-unknown', [$sucre, $tomato]);
        self::assertSame(AllergenStatus::UNKNOWN, $sync->refreshDish($unknown));
        self::assertNull($unknown->getAllergensCache());
    }

    public function testSyncAllSummaryCounts(): void
    {
        $summary = $this->syncService()->syncAll();

        self::assertSame(['resolved' => 1, 'missing' => 12, 'errors' => 0, 'skipped' => 43], $summary);
    }

    private function syncService(): AllergenSyncService
    {
        $http = new MockHttpClient(function (string $method, string $url): MockResponse {
            if (str_contains($url, '3017620422003')) {
                return new MockResponse(json_encode([
                    'status' => 1,
                    'product' => ['allergens_tags' => ['en:milk', 'en:nuts', 'en:soybeans']],
                ]));
            }

            return new MockResponse(json_encode(['status' => 0]));
        });

        return new AllergenSyncService(
            new OpenFoodFactsClient($http, new ArrayAdapter()),
            self::$em,
            0, // no throttle against the mock
        );
    }

    private function ingredient(string $name): Ingredient
    {
        return self::$em->getRepository(Ingredient::class)->findOneBy(['name' => $name]);
    }

    /** @param Ingredient[] $ingredients */
    private function freshDish(string $slug, array $ingredients): Dish
    {
        $category = self::$em->getRepository(Category::class)->findOneBy(['slug' => 'entrees']);
        $dish = (new Dish())
            ->setName($slug)->setSlug($slug)->setPriceSellCents(1000)->setCategory($category);
        foreach ($ingredients as $ingredient) {
            $dish->addRecipeItem((new RecipeItem())
                ->setIngredient($ingredient)->setQuantity('10.000')->setUnit($ingredient->getBaseUnit() === Unit::PIECE ? Unit::PIECE : Unit::G));
        }
        self::$em->persist($dish);
        self::$em->flush();

        return $dish;
    }
}
