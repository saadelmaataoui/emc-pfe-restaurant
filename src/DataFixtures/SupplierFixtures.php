<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Supplier;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class SupplierFixtures extends Fixture
{
    public const REF_PRIMEURS = 'supplier-primeurs';
    public const REF_POISSON = 'supplier-poisson';
    public const REF_SEC = 'supplier-sec';

    public function load(ObjectManager $manager): void
    {
        $rows = [
            [self::REF_PRIMEURS, 'Souss Primeurs', 'Hassan El Fassi', 'contact@souss-primeurs.ma', '+212 528 00 00 01'],
            [self::REF_POISSON, 'Atlantic Fish & Viandes Agadir', 'Nadia Berrada', 'commandes@atlantic-fish.ma', '+212 528 00 00 02'],
            [self::REF_SEC, 'Elite Dairy & Sec', 'Youssef Amrani', 'vente@elite-dairy.ma', '+212 528 00 00 03'],
        ];

        foreach ($rows as [$ref, $name, $contact, $email, $phone]) {
            $supplier = (new Supplier())
                ->setName($name)
                ->setContactName($contact)
                ->setEmail($email)
                ->setPhone($phone);
            $manager->persist($supplier);
            $this->addReference($ref, $supplier);
        }

        $manager->flush();
    }
}
