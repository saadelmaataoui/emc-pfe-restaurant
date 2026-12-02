<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Ingredient;
use App\Entity\Supplier;
use App\Enum\Unit;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class IngredientFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [SupplierFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // [slug, name, base unit, stock (base unit), alert threshold, price cents/base unit, supplier ref, barcode mode]
        // Barcode modes: null = no barcode, 'off' = verified Open Food Facts code, 'ean' = generated checksum-valid
        // EAN-13 (Morocco 611 prefix) explicitly UNVERIFIED — Slice 4 treats unknown codes as allergen UNKNOWN.
        $rows = [
            // ---- Souss Primeurs: vegetables & fruit ----
            ['tomate', 'Tomate ronde', Unit::G, '15000', '3000', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['oignon', 'Oignon jaune', Unit::G, '20000', '4000', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['pomme-de-terre', 'Pomme de terre', Unit::G, '25000', '5000', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['carotte', 'Carotte', Unit::G, '12000', '2500', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['courgette', 'Courgette', Unit::G, '8000', '2000', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['poivron-rouge', 'Poivron rouge', Unit::G, '6000', '1500', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['poivron-vert', 'Poivron vert', Unit::G, '6000', '1500', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['aubergine', 'Aubergine', Unit::G, '5000', '1200', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['citron', 'Citron', Unit::G, '4000', '1000', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['citron-confit', 'Citron confit', Unit::PIECE, '60', '15', 150, SupplierFixtures::REF_PRIMEURS, null],
            ['ail', 'Ail', Unit::G, '2000', '500', 3, SupplierFixtures::REF_PRIMEURS, null],
            ['persil', 'Persil frais', Unit::G, '1500', '400', 4, SupplierFixtures::REF_PRIMEURS, null],
            ['coriandre', 'Coriandre fraîche', Unit::G, '1500', '400', 4, SupplierFixtures::REF_PRIMEURS, null],
            ['menthe', 'Menthe fraîche', Unit::G, '800', '200', 5, SupplierFixtures::REF_PRIMEURS, null],
            ['salade', 'Salade verte', Unit::G, '3000', '800', 2, SupplierFixtures::REF_PRIMEURS, null],
            ['concombre', 'Concombre', Unit::G, '4000', '1000', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['pomme', 'Pomme', Unit::G, '5000', '1200', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['orange', 'Orange', Unit::G, '8000', '2000', 1, SupplierFixtures::REF_PRIMEURS, null],
            ['banane', 'Banane', Unit::G, '4000', '1000', 1, SupplierFixtures::REF_PRIMEURS, null],
            // ---- Atlantic Fish & Viandes: meat & fish ----
            ['poulet', 'Poulet fermier', Unit::G, '20000', '5000', 6, SupplierFixtures::REF_POISSON, null],
            ['boeuf', 'Viande de bœuf', Unit::G, '15000', '4000', 11, SupplierFixtures::REF_POISSON, null],
            ['agneau', "Viande d'agneau", Unit::G, '12000', '3000', 13, SupplierFixtures::REF_POISSON, null],
            ['hache', 'Viande hachée bœuf', Unit::G, '8000', '2000', 10, SupplierFixtures::REF_POISSON, null],
            ['merguez', 'Merguez', Unit::G, '5000', '1200', 9, SupplierFixtures::REF_POISSON, null],
            ['daurade', 'Daurade royale', Unit::G, '10000', '2500', 12, SupplierFixtures::REF_POISSON, null],
            ['saumon', 'Saumon frais', Unit::G, '6000', '1500', 22, SupplierFixtures::REF_POISSON, null],
            ['crevettes', 'Crevettes décortiquées', Unit::G, '4000', '1000', 18, SupplierFixtures::REF_POISSON, null],
            ['calamars', 'Calamars', Unit::G, '5000', '1200', 14, SupplierFixtures::REF_POISSON, null],
            ['sardines', 'Sardines fraîches', Unit::G, '8000', '2000', 4, SupplierFixtures::REF_POISSON, null],
            // ---- Elite Dairy & Sec: dairy, dry goods, packaged ----
            ['lait', 'Lait frais', Unit::ML, '20000', '5000', 1, SupplierFixtures::REF_SEC, null],
            ['beurre', 'Beurre doux', Unit::G, '5000', '1200', 9, SupplierFixtures::REF_SEC, null],
            ['creme', 'Crème fraîche', Unit::ML, '3000', '800', 6, SupplierFixtures::REF_SEC, 'ean'],
            ['rape', 'Fromage râpé', Unit::G, '4000', '1000', 12, SupplierFixtures::REF_SEC, 'ean'],
            ['mozzarella', 'Mozzarella', Unit::G, '3000', '800', 14, SupplierFixtures::REF_SEC, 'ean'],
            ['yaourt', 'Yaourt nature', Unit::PIECE, '80', '20', 250, SupplierFixtures::REF_SEC, 'ean'],
            ['oeufs', 'Œufs frais', Unit::PIECE, '200', '50', 150, SupplierFixtures::REF_SEC, null],
            ['couscous', 'Couscous moyen', Unit::G, '15000', '3000', 2, SupplierFixtures::REF_SEC, null],
            ['farine', 'Farine T55', Unit::G, '20000', '4000', 1, SupplierFixtures::REF_SEC, null],
            ['semoule', 'Semoule fine', Unit::G, '8000', '2000', 2, SupplierFixtures::REF_SEC, null],
            ['riz', 'Riz long', Unit::G, '10000', '2500', 2, SupplierFixtures::REF_SEC, null],
            ['spaghetti', 'Spaghetti', Unit::G, '8000', '2000', 2, SupplierFixtures::REF_SEC, 'ean'],
            ['huile-olive', "Huile d'olive", Unit::ML, '10000', '2500', 8, SupplierFixtures::REF_SEC, 'ean'],
            ['huile-tournesol', 'Huile de tournesol', Unit::ML, '8000', '2000', 2, SupplierFixtures::REF_SEC, null],
            ['sucre', 'Sucre en poudre', Unit::G, '10000', '2500', 1, SupplierFixtures::REF_SEC, 'ean'],
            ['miel', 'Miel', Unit::G, '2000', '500', 15, SupplierFixtures::REF_SEC, null],
            ['nutella', 'Nutella', Unit::G, '3000', '800', 18, SupplierFixtures::REF_SEC, 'off'],
            ['chocolat', 'Chocolat noir 70%', Unit::G, '2000', '500', 25, SupplierFixtures::REF_SEC, 'ean'],
            ['cafe', 'Café moulu', Unit::G, '3000', '800', 20, SupplierFixtures::REF_SEC, 'ean'],
            ['the', 'Thé vert', Unit::G, '1500', '400', 12, SupplierFixtures::REF_SEC, 'ean'],
            ['sel', 'Sel fin', Unit::G, '5000', '1000', 1, SupplierFixtures::REF_SEC, null],
            ['poivre', 'Poivre noir', Unit::G, '800', '200', 30, SupplierFixtures::REF_SEC, null],
            ['cumin', 'Cumin moulu', Unit::G, '600', '150', 25, SupplierFixtures::REF_SEC, null],
            ['paprika', 'Paprika', Unit::G, '600', '150', 20, SupplierFixtures::REF_SEC, null],
            ['cannelle', 'Cannelle', Unit::G, '400', '100', 35, SupplierFixtures::REF_SEC, null],
            ['harissa', 'Harissa', Unit::G, '1000', '250', 8, SupplierFixtures::REF_SEC, 'ean'],
            ['concentre-tomate', 'Concentré de tomate', Unit::G, '3000', '800', 4, SupplierFixtures::REF_SEC, 'ean'],
        ];

        $eanCounter = 0;
        foreach ($rows as [$slug, $name, $unit, $stock, $threshold, $price, $supplierRef, $barcodeMode]) {
            $ingredient = (new Ingredient())
                ->setName($name)
                ->setBaseUnit($unit)
                ->setStockQty($stock.'.000')
                ->setAlertThreshold($threshold.'.000')
                ->setPurchasePriceCents($price)
                ->setSupplier($this->getReference($supplierRef, Supplier::class));

            if ('off' === $barcodeMode) {
                // Verified 2026-12-02 against Open Food Facts (Nutella, allergens milk/nuts/soybeans).
                $ingredient->setBarcode('3017620422003');
            } elseif ('ean' === $barcodeMode) {
                $ingredient->setBarcode(self::generateEan13($eanCounter++));
            }

            $manager->persist($ingredient);
            $this->addReference('ingredient-'.$slug, $ingredient);
        }

        $manager->flush();
    }

    /** Deterministic checksum-valid EAN-13 with Morocco (611) prefix. UNVERIFIED content. */
    private static function generateEan13(int $index): string
    {
        $base = '611125'.str_pad((string) (100000 + $index * 7919), 6, '0', STR_PAD_LEFT);
        $sum = 0;
        for ($i = 0; $i < 12; ++$i) {
            $sum += ((int) $base[$i]) * (0 === $i % 2 ? 1 : 3);
        }

        return $base.((10 - ($sum % 10)) % 10);
    }
}
