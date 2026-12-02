<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Enum\AllergenStatus;
use Doctrine\ORM\EntityManagerInterface;

final class AllergenSyncService
{
    private const array LABELS_FR = [
        'milk' => 'Lait',
        'nuts' => 'Fruits à coque',
        'peanuts' => 'Arachides',
        'soybeans' => 'Soja',
        'gluten' => 'Gluten',
        'eggs' => 'Œufs',
        'fish' => 'Poisson',
        'crustaceans' => 'Crustacés',
        'molluscs' => 'Mollusques',
        'mustard' => 'Moutarde',
        'celery' => 'Céleri',
        'sesame_seeds' => 'Sésame',
        'sulphur_dioxide_and_sulphites' => 'Sulfites',
        'lupin' => 'Lupin',
    ];

    public function __construct(
        private OpenFoodFactsClient $client,
        private EntityManagerInterface $em,
        private int $throttleMicroseconds = 400000,
    ) {
    }

    /**
     * Syncs every barcoded ingredient, then refreshes every dish.
     * Paced: OFF throttles rapid bursts (observed HTTP 429 past ~10 hits).
     *
     * @return array{resolved: int, missing: int, errors: int, skipped: int}
     */
    public function syncAll(): array
    {
        $summary = ['resolved' => 0, 'missing' => 0, 'errors' => 0, 'skipped' => 0];

        foreach ($this->em->getRepository(Ingredient::class)->findAll() as $ingredient) {
            $outcome = $this->syncIngredient($ingredient);
            ++$summary[$outcome];
            if ('skipped' !== $outcome && $this->throttleMicroseconds > 0) {
                usleep($this->throttleMicroseconds);
            }
        }
        foreach ($this->em->getRepository(Dish::class)->findAll() as $dish) {
            $this->refreshDish($dish);
        }
        $this->em->flush();

        return $summary;
    }

    /** @return 'resolved'|'missing'|'errors'|'skipped' (no flush; caller flushes) */
    public function syncIngredient(Ingredient $ingredient): string
    {
        $barcode = $ingredient->getBarcode();
        if (null === $barcode || '' === trim($barcode)) {
            return 'skipped';
        }

        $result = $this->client->fetchByBarcode($barcode);
        if ('found' === $result['status']) {
            $ingredient->setOffAllergens(array_map(self::label(...), $result['allergens']));
            $ingredient->setOffSyncedAt(new \DateTimeImmutable());

            return 'resolved';
        }

        if ('missing' === $result['status']) {
            // Product unknown or no allergen data: explicit unverified state.
            $ingredient->setOffAllergens(null);
            $ingredient->setOffSyncedAt(new \DateTimeImmutable());

            return 'missing';
        }

        // Transport/API error: keep previous data, report for retry.
        return 'errors';
    }

    /**
     * Tri-state from packaged-ingredient coverage (Q5):
     * VERIFIED = every barcoded ingredient resolved; PARTIAL = some;
     * UNKNOWN = none (or no barcoded ingredient at all). Fresh produce
     * without barcode is neutral. No flush; caller flushes.
     */
    public function refreshDish(Dish $dish): AllergenStatus
    {
        $packaged = $resolved = 0;
        $tags = [];
        foreach ($this->dishIngredients($dish) as $ingredient) {
            if (null === $ingredient->getBarcode() || '' === trim($ingredient->getBarcode())) {
                continue;
            }
            ++$packaged;
            if (null !== $ingredient->getOffAllergens()) {
                ++$resolved;
                array_push($tags, ...$ingredient->getOffAllergens());
            }
        }

        $status = match (true) {
            $packaged > 0 && $resolved === $packaged => AllergenStatus::VERIFIED,
            $resolved > 0 => AllergenStatus::PARTIAL,
            default => AllergenStatus::UNKNOWN,
        };

        $dish->setAllergenStatus($status);
        $tags = array_values(array_unique($tags));
        sort($tags);
        $dish->setAllergensCache([] === $tags ? null : $tags);

        return $status;
    }

    /** @return array<int, Ingredient> distinct ingredients incl. preparations */
    private function dishIngredients(Dish $dish): array
    {
        $byId = [];
        foreach ($dish->getRecipeItems() as $line) {
            $byId[$line->getIngredient()->getId()] = $line->getIngredient();
        }
        foreach ($dish->getDishPreparations() as $usage) {
            foreach ($usage->getPreparation()->getItems() as $line) {
                $byId[$line->getIngredient()->getId()] = $line->getIngredient();
            }
        }

        return array_values($byId);
    }

    private static function label(string $tag): string
    {
        return self::LABELS_FR[$tag] ?? ucfirst(str_replace(['-', '_'], ' ', $tag));
    }
}
