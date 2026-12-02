<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Menu;
use App\Enum\Course;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MenuController extends AbstractController
{
    #[Route('/menu', name: 'app_menu')]
    public function index(EntityManagerInterface $em): Response
    {
        $categories = $em->getRepository(Category::class)->findBy([], ['sortOrder' => 'ASC']);
        $menus = $em->getRepository(Menu::class)->findBy(['isActive' => true]);

        $grouped = [];
        foreach ($menus as $menu) {
            $slots = [];
            foreach ($menu->getComponents() as $component) {
                $slots[$component->getCourse()->value][] = $component->getDish();
            }
            $grouped[] = ['menu' => $menu, 'slots' => $slots];
        }

        return $this->render('menu/index.html.twig', [
            'categories' => $categories,
            'formulas' => $grouped,
            'courses' => Course::cases(),
        ]);
    }
}
