<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\BasePreparation;
use App\Entity\Ingredient;
use App\Entity\PreparationItem;
use App\Enum\Unit;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class PreparationFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [IngredientFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // [slug, name, batch qty, batch unit, notes, [[ingredient slug, qty, unit], ...]]
        $rows = [
            ['sauce-tomate', 'Sauce tomate maison', '2000', Unit::G, 'Base mijotée, utilisée pour pizzas et pâtes.', [
                ['tomate', '1500', Unit::G],
                ['oignon', '200', Unit::G],
                ['ail', '30', Unit::G],
                ['huile-olive', '100', Unit::ML],
                ['sel', '10', Unit::G],
                ['poivre', '3', Unit::G],
                ['concentre-tomate', '200', Unit::G],
            ]],
            ['pate-pizza', 'Pâte à pizza', '1500', Unit::G, 'Poussée 24h, 5 pâtons par batch.', [
                ['farine', '1000', Unit::G],
                ['huile-olive', '50', Unit::ML],
                ['sel', '15', Unit::G],
                ['sucre', '10', Unit::G],
            ]],
            ['chermoula', 'Chermoula', '500', Unit::G, 'Marinade marocaine pour poissons grillés.', [
                ['coriandre', '100', Unit::G],
                ['persil', '100', Unit::G],
                ['ail', '40', Unit::G],
                ['cumin', '15', Unit::G],
                ['paprika', '15', Unit::G],
                ['huile-olive', '150', Unit::ML],
                ['citron', '80', Unit::G],
                ['sel', '10', Unit::G],
            ]],
            ['creme-patissiere', 'Crème pâtissière', '1000', Unit::G, 'Préparée chaque matin pour les desserts.', [
                ['lait', '600', Unit::ML],
                ['oeufs', '4', Unit::PIECE],
                ['sucre', '150', Unit::G],
                ['farine', '60', Unit::G],
            ]],
            ['pate-crepe', 'Pâte à crêpe', '1500', Unit::G, 'Repos 1h minimum avant cuisson.', [
                ['farine', '500', Unit::G],
                ['lait', '800', Unit::ML],
                ['oeufs', '6', Unit::PIECE],
                ['sucre', '60', Unit::G],
                ['beurre', '50', Unit::G],
            ]],
        ];

        foreach ($rows as [$slug, $name, $batchQty, $batchUnit, $notes, $items]) {
            $prep = (new BasePreparation())
                ->setName($name)
                ->setBatchQty($batchQty.'.000')
                ->setBatchUnit($batchUnit)
                ->setNotes($notes);

            foreach ($items as [$ingredientSlug, $qty, $unit]) {
                $prep->addItem((new PreparationItem())
                    ->setIngredient($this->getReference('ingredient-'.$ingredientSlug, Ingredient::class))
                    ->setQuantity($qty.'.000')
                    ->setUnit($unit));
            }

            $manager->persist($prep);
            $this->addReference('prep-'.$slug, $prep);
        }

        $manager->flush();
    }
}
