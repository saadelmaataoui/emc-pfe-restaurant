<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Dish;
use App\Entity\Menu;
use App\Entity\MenuComponent;
use App\Enum\Course;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class MenuFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [DishFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // [ref, name, price MAD, description, [course => [dish slugs in position order]]]
        $rows = [
            ['menu-dejeuner', 'Formule Déjeuner', 89, 'Entrée + plat + dessert au choix, servie le midi en semaine.', [
                Course::STARTER->value => ['harira', 'salade-marocaine', 'zaalouk'],
                Course::MAIN->value => ['tagine-poulet-citron', 'kefta-oeuf', 'spaghetti-bolognaise', 'pizza-margherita'],
                Course::DESSERT->value => ['salade-oranges', 'riz-au-lait', 'the-menthe'],
            ]],
            ['menu-royal', 'Menu Soir Royal', 149, 'Le meilleur de la carte en trois services, le soir.', [
                Course::STARTER->value => ['briouates-poulet', 'zaalouk', 'salade-marocaine'],
                Course::MAIN->value => ['couscous-royal', 'daurade-chermoula', 'tagine-agneau-legumes', 'crevettes-pilpil'],
                Course::DESSERT->value => ['crepe-nutella', 'mousse-chocolat', 'tarte-pommes'],
            ]],
        ];

        foreach ($rows as [$ref, $name, $priceMad, $description, $courses]) {
            $menu = (new Menu())
                ->setName($name)
                ->setPriceCents($priceMad * 100)
                ->setDescription($description);

            foreach ($courses as $courseValue => $dishSlugs) {
                $course = Course::from($courseValue);
                foreach ($dishSlugs as $position => $dishSlug) {
                    $menu->addComponent((new MenuComponent())
                        ->setCourse($course)
                        ->setPosition($position)
                        ->setDish($this->getReference('dish-'.$dishSlug, Dish::class)));
                }
            }

            $manager->persist($menu);
            $this->addReference($ref, $menu);
        }

        $manager->flush();
    }
}
