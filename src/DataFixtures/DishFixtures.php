<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\BasePreparation;
use App\Entity\Category;
use App\Entity\Dish;
use App\Entity\DishPreparation;
use App\Entity\Ingredient;
use App\Entity\RecipeItem;
use App\Enum\Unit;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class DishFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [IngredientFixtures::class, PreparationFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $categories = [];
        foreach ([
            ['entrees', 'Entrées', 1],
            ['tagines', 'Tagines & Grillades', 2],
            ['poissons', 'Poissons', 3],
            ['pizzas', 'Pizzas & Pâtes', 4],
            ['desserts', 'Desserts & Boissons', 5],
        ] as [$slug, $name, $sort]) {
            $category = (new Category())->setName($name)->setSlug($slug)->setSortOrder($sort);
            $manager->persist($category);
            $categories[$slug] = $category;
        }

        // [slug, name, category, price MAD, description, recipe [[ingredient, qty, unit]], preps [[prep, qty, unit]]]
        $rows = [
            ['harira', 'Harira traditionnelle', 'entrees', 25, 'Soupe onctueuse à la tomate, servie avec dattes et chebakia.', [
                ['tomate', '120', Unit::G], ['oignon', '30', Unit::G], ['persil', '5', Unit::G],
                ['coriandre', '5', Unit::G], ['huile-olive', '10', Unit::ML], ['sel', '2', Unit::G],
                ['poivre', '1', Unit::G], ['cumin', '1', Unit::G], ['boeuf', '40', Unit::G],
            ], []],
            ['salade-marocaine', 'Salade marocaine', 'entrees', 30, 'Tomates, concombre et oignons, assaisonnement citron et huile d’olive.', [
                ['tomate', '150', Unit::G], ['concombre', '100', Unit::G], ['oignon', '30', Unit::G],
                ['persil', '5', Unit::G], ['huile-olive', '15', Unit::ML], ['citron', '20', Unit::G], ['sel', '2', Unit::G],
            ], []],
            ['briouates-poulet', 'Briouates au poulet (x4)', 'entrees', 35, 'Feuilletés croustillants au poulet, cannelle et herbes.', [
                ['poulet', '120', Unit::G], ['oignon', '30', Unit::G], ['persil', '5', Unit::G],
                ['coriandre', '5', Unit::G], ['huile-tournesol', '20', Unit::ML], ['sel', '2', Unit::G],
                ['poivre', '1', Unit::G], ['cannelle', '1', Unit::G],
            ], []],
            ['zaalouk', 'Zaalouk d’aubergines', 'entrees', 28, 'Caviar d’aubergines fumées, tomate et cumin.', [
                ['aubergine', '200', Unit::G], ['tomate', '80', Unit::G], ['ail', '8', Unit::G],
                ['huile-olive', '20', Unit::ML], ['cumin', '2', Unit::G], ['paprika', '2', Unit::G], ['sel', '2', Unit::G],
            ], []],
            ['tagine-poulet-citron', 'Tagine poulet citron confit', 'tagines', 55, 'Le classique : poulet fermier, citron confit et olives.', [
                ['poulet', '300', Unit::G], ['oignon', '80', Unit::G], ['citron-confit', '1', Unit::PIECE],
                ['huile-olive', '20', Unit::ML], ['ail', '8', Unit::G], ['persil', '5', Unit::G],
                ['coriandre', '5', Unit::G], ['sel', '3', Unit::G], ['poivre', '1', Unit::G], ['cumin', '2', Unit::G],
            ], []],
            ['tagine-agneau-legumes', 'Tagine agneau aux légumes', 'tagines', 65, 'Agneau fondant et légumes du Souss, cuisson lente.', [
                ['agneau', '300', Unit::G], ['carotte', '80', Unit::G], ['courgette', '80', Unit::G],
                ['pomme-de-terre', '100', Unit::G], ['oignon', '60', Unit::G], ['huile-olive', '20', Unit::ML],
                ['ail', '8', Unit::G], ['persil', '5', Unit::G], ['sel', '3', Unit::G], ['poivre', '1', Unit::G], ['cumin', '2', Unit::G],
            ], []],
            ['couscous-royal', 'Couscous royal', 'tagines', 70, 'Grain fin, trois viandes et légumes, bouillon à part.', [
                ['couscous', '200', Unit::G], ['poulet', '150', Unit::G], ['agneau', '100', Unit::G],
                ['merguez', '80', Unit::G], ['carotte', '60', Unit::G], ['courgette', '60', Unit::G],
                ['oignon', '40', Unit::G], ['beurre', '15', Unit::G],
            ], []],
            ['brochettes-mixtes', 'Brochettes mixtes', 'tagines', 60, 'Bœuf et poulet marinés, grillés au feu de bois.', [
                ['boeuf', '150', Unit::G], ['poulet', '150', Unit::G], ['poivron-rouge', '30', Unit::G],
                ['poivron-vert', '30', Unit::G], ['oignon', '40', Unit::G], ['huile-olive', '15', Unit::ML],
                ['cumin', '2', Unit::G], ['paprika', '2', Unit::G], ['sel', '3', Unit::G],
            ], []],
            ['kefta-oeuf', 'Kefta tagine à l’œuf', 'tagines', 50, 'Kefta épicée, sauce tomate et œufs pochés.', [
                ['hache', '250', Unit::G], ['tomate', '100', Unit::G], ['oignon', '40', Unit::G],
                ['oeufs', '2', Unit::PIECE], ['huile-olive', '15', Unit::ML], ['cumin', '2', Unit::G],
                ['paprika', '2', Unit::G], ['sel', '2', Unit::G],
            ], []],
            ['daurade-chermoula', 'Daurade grillée à la chermoula', 'poissons', 75, 'Daurade entière du port d’Agadir, marinade chermoula.', [
                ['daurade', '400', Unit::G], ['citron', '30', Unit::G], ['huile-olive', '10', Unit::ML],
            ], [['chermoula', '60', Unit::G]]],
            ['pastilla-mer', 'Pastilla aux fruits de mer', 'poissons', 65, 'Feuilleté doré aux trois poissons, sauce légère.', [
                ['crevettes', '100', Unit::G], ['calamars', '100', Unit::G], ['daurade', '80', Unit::G],
                ['oignon', '40', Unit::G], ['persil', '8', Unit::G], ['coriandre', '8', Unit::G],
                ['huile-olive', '20', Unit::ML], ['sel', '2', Unit::G], ['poivre', '1', Unit::G], ['cumin', '1', Unit::G],
            ], []],
            ['sardines-grillees', 'Sardines grillées', 'poissons', 40, 'Sardines fraîches grillées, chermoula et citron.', [
                ['sardines', '350', Unit::G], ['citron', '30', Unit::G], ['huile-olive', '10', Unit::ML],
            ], [['chermoula', '40', Unit::G]]],
            ['crevettes-pilpil', 'Tagine crevettes pil-pil', 'poissons', 68, 'Crevettes sautées à l’ail, relevées à l’harissa.', [
                ['crevettes', '250', Unit::G], ['tomate', '100', Unit::G], ['ail', '15', Unit::G],
                ['huile-olive', '30', Unit::ML], ['paprika', '3', Unit::G], ['harissa', '10', Unit::G],
                ['persil', '5', Unit::G], ['sel', '2', Unit::G],
            ], []],
            ['pizza-margherita', 'Pizza Margherita', 'pizzas', 45, 'Sauce tomate maison, mozzarella fondante, pâte 24h.', [
                ['mozzarella', '100', Unit::G],
            ], [['pate-pizza', '280', Unit::G], ['sauce-tomate', '120', Unit::G]]],
            ['pizza-mer', 'Pizza fruits de mer', 'pizzas', 60, 'Crevettes, calamars et mozzarella sur base tomate.', [
                ['crevettes', '80', Unit::G], ['calamars', '60', Unit::G], ['mozzarella', '80', Unit::G],
            ], [['pate-pizza', '280', Unit::G], ['sauce-tomate', '100', Unit::G]]],
            ['spaghetti-bolognaise', 'Spaghetti bolognaise', 'pizzas', 48, 'Sauce mijotée 3h, parmesan… pardon, fromage râpé.', [
                ['spaghetti', '120', Unit::G], ['hache', '120', Unit::G], ['oignon', '30', Unit::G], ['rape', '20', Unit::G],
            ], [['sauce-tomate', '150', Unit::G]]],
            ['spaghetti-mer', 'Spaghetti aux fruits de mer', 'pizzas', 58, 'Tomate fraîche, ail et persil, pêche du jour.', [
                ['spaghetti', '120', Unit::G], ['crevettes', '80', Unit::G], ['calamars', '60', Unit::G],
                ['tomate', '80', Unit::G], ['ail', '10', Unit::G], ['huile-olive', '20', Unit::ML], ['persil', '5', Unit::G],
            ], []],
            ['crepe-nutella', 'Crêpe Nutella', 'desserts', 30, 'Crêpe moelleuse, généreuse couche de Nutella.', [
                ['nutella', '50', Unit::G],
            ], [['pate-crepe', '150', Unit::G]]],
            ['mousse-chocolat', 'Mousse au chocolat', 'desserts', 32, 'Chocolat noir 70%, aérienne et intense.', [
                ['chocolat', '60', Unit::G], ['oeufs', '2', Unit::PIECE], ['sucre', '20', Unit::G], ['beurre', '10', Unit::G],
            ], []],
            ['salade-oranges', 'Salade d’oranges à la marocaine', 'desserts', 25, 'Oranges, cannelle et menthe ciselée.', [
                ['orange', '200', Unit::G], ['sucre', '10', Unit::G], ['cannelle', '1', Unit::G], ['menthe', '2', Unit::G],
            ], []],
            ['riz-au-lait', 'Riz au lait à la cannelle', 'desserts', 22, 'Crémeux, douceur d’enfance.', [
                ['riz', '80', Unit::G], ['lait', '250', Unit::ML], ['sucre', '40', Unit::G], ['cannelle', '2', Unit::G],
            ], []],
            ['tarte-pommes', 'Tarte aux pommes', 'desserts', 35, 'Pommes caramélisées, pâte maison au beurre.', [
                ['pomme', '200', Unit::G], ['farine', '100', Unit::G], ['sucre', '50', Unit::G],
                ['beurre', '40', Unit::G], ['oeufs', '1', Unit::PIECE], ['cannelle', '2', Unit::G],
            ], []],
            ['the-menthe', 'Thé à la menthe', 'desserts', 15, 'Thé vert, menthe fraîche, versé de haut.', [
                ['the', '5', Unit::G], ['menthe', '5', Unit::G], ['sucre', '20', Unit::G],
            ], []],
        ];

        foreach ($rows as [$slug, $name, $categorySlug, $priceMad, $description, $recipe, $preps]) {
            $dish = (new Dish())
                ->setName($name)
                ->setSlug($slug)
                ->setDescription($description)
                ->setPriceSellCents($priceMad * 100)
                ->setCategory($categories[$categorySlug]);

            foreach ($recipe as [$ingredientSlug, $qty, $unit]) {
                $dish->addRecipeItem((new RecipeItem())
                    ->setIngredient($this->getReference('ingredient-'.$ingredientSlug, Ingredient::class))
                    ->setQuantity($qty.'.000')
                    ->setUnit($unit));
            }

            foreach ($preps as [$prepSlug, $qty, $unit]) {
                $dish->addDishPreparation((new DishPreparation())
                    ->setPreparation($this->getReference('prep-'.$prepSlug, BasePreparation::class))
                    ->setQuantity($qty.'.000')
                    ->setUnit($unit));
            }

            $manager->persist($dish);
            $this->addReference('dish-'.$slug, $dish);
        }

        $manager->flush();
    }
}
