<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class UserFixtures extends Fixture
{
    public const REF_MANAGER = 'user-manager';
    public const REF_KITCHEN = 'user-kitchen';
    public const REF_SERVER = 'user-server';
    public const REF_SERVER_2 = 'user-server-2';

    /** Demo password for every seeded account (documented in INSTALL.md). */
    public const DEMO_PASSWORD = 'demo1234';

    public function load(ObjectManager $manager): void
    {
        $rows = [
            [self::REF_MANAGER, 'manager@resto.ma', 'Salma Idrissi (Gérante)', ['ROLE_MANAGER']],
            [self::REF_KITCHEN, 'cuisine@resto.ma', 'Chef Karim', ['ROLE_KITCHEN']],
            [self::REF_SERVER, 'serveur@resto.ma', 'Mehdi (Serveur)', ['ROLE_SERVER']],
            [self::REF_SERVER_2, 'serveur2@resto.ma', 'Sara (Serveuse)', ['ROLE_SERVER']],
        ];

        $hash = password_hash(self::DEMO_PASSWORD, PASSWORD_BCRYPT);

        foreach ($rows as [$ref, $email, $displayName, $roles]) {
            $user = (new User())
                ->setEmail($email)
                ->setDisplayName($displayName)
                ->setRoles($roles)
                ->setPassword($hash);
            $manager->persist($user);
            $this->addReference($ref, $user);
        }

        $manager->flush();
    }
}
