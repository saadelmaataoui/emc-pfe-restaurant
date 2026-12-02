# Slice 1A — Enums & Core Domain Entities

Date: 2026-12-01 (headless agent run)
Scope: `src/Enum/` (5 files) + `src/Entity/` (8 files), no placeholders.

## Files written

Enums (`App\Enum`, backed string enums, `declare(strict_types=1)`):
- `src/Enum/Unit.php` — pre-existing, verified conforming (KG/G/L/ML/PIECE + `family()` + `toBaseFactor()`); kept as-is.
- `src/Enum/AllergenStatus.php` — VERIFIED / PARTIAL / UNKNOWN.
- `src/Enum/MovementType.php` — IN, OUT_SERVICE, OUT_LOSS, OUT_EXPIRED, OUT_BREAKAGE, OUT_ERROR, ADJUSTMENT_POSITIVE, ADJUSTMENT_NEGATIVE.
- `src/Enum/OrderItemStatus.php` — PENDING, IN_PREPARATION, SERVED, CANCELLED.
- `src/Enum/InventoryStatus.php` — DRAFT, VALIDATED.

Entities (`App\Entity`, Doctrine ORM 3 attributes, MySQL 8):
- `src/Entity/Category.php` — name, slug (unique), sortOrder; OneToMany dishes.
- `src/Entity/Supplier.php` — name, contactName/email/phone (nullable); OneToMany ingredients.
- `src/Entity/Ingredient.php` — name (unique), baseUnit enum, stockQty + alertThreshold DECIMAL(12,3) as string, purchasePriceCents int, barcode (nullable unique), offAllergens JSON (nullable), offSyncedAt (nullable); ManyToOne supplier (nullable); `isLowStock()` helper.
- `src/Entity/Dish.php` — name, slug (unique), description (nullable text), priceSellCents int, isActive, isAvailable (denormalized), allergenStatus enum, allergensCache JSON (nullable); ManyToOne category (not null); OneToMany recipeItems + dishPreparations with persist/remove cascade + orphanRemoval.
- `src/Entity/RecipeItem.php` — quantity DECIMAL(10,3), unit enum; ManyToOne dish (CASCADE) + ingredient.
- `src/Entity/BasePreparation.php` — name (unique), batchQty decimal, batchUnit enum, notes (nullable text); OneToMany items (cascade/orphanRemoval) + dishUsages.
- `src/Entity/PreparationItem.php` — quantity decimal, unit enum; ManyToOne preparation (CASCADE) + ingredient.
- `src/Entity/DishPreparation.php` — quantity decimal, unit enum; ManyToOne dish (CASCADE) + preparation.

Conventions applied: money in integer cents, decimals mapped as string, stock documented as base-unit storage, enum columns via `enumType:`.

## Verification

- `php -l` on all 13 files: **no syntax errors** (5 Enum + 8 Entity).
- Runtime check `App\Enum\Unit::cases()` via `vendor/autoload.php`: families and factors correct (kg→mass/1000, g→mass/1, l→volume/1000, ml→volume/1, piece→unit/1).

## Next slice (not done here)

Menu / Order / StockMovement / Inventory entities, per the Slice 1A boundary (enums + the 8 core entities above).
