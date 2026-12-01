PFE Challenge EMC — Sujet 2 Restaurant: technical execution plan
Scope check first. I read the challenge process, the subject brief, and your repo. One gap matters: the repo currently holds only Doctrine libs in the composer manifest, with no src/, config/, or Symfony skeleton. So step zero is bootstrapping the Symfony 7.4 webapp, then executing the plan below. PHP 8.5 satisfies the 8.2+ requirement.

Time frame: ~26h left until Dec 2, 22:00 (Morocco). Suggested order: bootstrap + entities + migrations tonight, rules + tests next, then product UI, OFF integration, and finally Docker + docs. Three solid levels beat five rushed ones, per the grading weights (Method 45 / Result 55 / AI bonus +15).

---

SECTION 1 — Architecture & data modeling (Niveau 1)
1.1 Bootstrap (step zero)
The workspace already has git history, so scaffold beside it and merge rather than overwriting .git:

cd /home/saad/Projects
symfony new resto-tmp --webapp --version=7.4 --php=8.2
cp -a resto-tmp/. emc-pfe-restaurant/ # keep existing .git, docs/, ai-traces/
cd emc-pfe-restaurant
composer require orm doctrine/doctrine-fixtures-bundle --dev fakerphp/faker --dev
php bin/console doctrine:database:create
Commit immediately with a message like chore: bootstrap Symfony 7.4 webapp skeleton.

1.2 Entity map (Doctrine ORM 3, MySQL 8)
Conventions: integer auto-increment ids, DATETIMEIMMUTABLE timestamps, money in integer cents, stock in base units (see 1.3). Table names in snakecase.

| Entity | Key fields | Relations | |---|---|---| | Category | name string(100) unique, slug, sortOrder int | OneToMany → Dish | | Dish | name, slug unique, description text, priceSellCents int, isActive bool, isAvailable bool (denormalized), allergenStatus enum, allergensCache json nullable | ManyToOne → Category; OneToMany → RecipeItem, DishPreparation, OrderItem | | Menu | name, description, priceCents int, isActive bool | OneToMany → MenuComponent | | MenuComponent | course enum (STARTER/MAIN/DESSERT), position int | ManyToOne → Menu, Dish (eligible dish) | | Ingredient | name unique, baseUnit enum, stockQty decimal(12,3) in base unit, alertThreshold decimal, purchasePriceCents int per base unit, barcode string(13) nullable unique, offAllergens json nullable, offSyncedAt nullable | ManyToOne → Supplier; OneToMany → RecipeItem, StockMovement, InventoryLine | | Supplier | name, contactName, email, phone | OneToMany → Ingredient | | RecipeItem | quantity decimal(10,3), unit enum | ManyToOne → Dish, Ingredient | | BasePreparation | name (e.g. "sauce tomate"), batchQty decimal, batchUnit enum, notes | OneToMany → PreparationItem; OneToMany → DishPreparation | | PreparationItem | quantity, unit | ManyToOne → BasePreparation, Ingredient | | DishPreparation | quantity, unit (amount of prep per dish portion) | ManyToOne → Dish, BasePreparation | | StockMovement | type enum, qtyBase decimal signed, unitCostCents int nullable (snapshot), reason string nullable, createdAt, createdBy | ManyToOne → Ingredient, User nullable, OrderItem nullable | | RestaurantOrder | number string unique (e.g. 2026-1201-001), tableNumber int, status enum, createdAt, closedAt nullable | ManyToOne → User (server); OneToMany → OrderItem | | OrderItem | qty int, unitPriceCents int (snapshot), unitCostCents int (snapshot), status enum, decrementedAt nullable | ManyToOne → RestaurantOrder; ManyToOne → Dish nullable; ManyToOne → Menu nullable; self-ref parent/children for menu choices | | PhysicalInventory | status enum (DRAFT/VALIDATED), note, createdAt, validatedAt nullable | ManyToOne → User; OneToMany → InventoryLine | | InventoryLine | theoreticalQty, countedQty nullable, variance computed, unitCostCents snapshot | ManyToOne → PhysicalInventory, Ingredient | | User | email unique, password hashed, roles json, displayName | — |

Two deliberate names. RestaurantOrder avoids the ORDER SQL/DQL keyword entirely; mapping an Order class to a quoted table works but keeps biting in DQL. MenuComponent models one eligible dish inside one course slot, which is what "entrée + plat + dessert au choix" needs.

The Dish entity sketch:

#[ORM\Entity]
class Dish
{ #[ORM\Id, ORM\GeneratedValue, ORM\Column]
private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 160, unique: true)]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column] // cents, never float
    private int $priceSellCents = 0;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column] // refreshed by AvailabilityChecker after stock changes
    private bool $isAvailable = true;

    #[ORM\ManyToOne(inversedBy: 'dishes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Category $category = null;

    /** @var Collection<int, RecipeItem> */
    #[ORM\OneToMany(mappedBy: 'dish', targetEntity: RecipeItem::class,
        cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $recipeItems;

}
1.3 Units: store base, convert at the edges
enum Unit: string
{
case KG = 'kg'; case G = 'g';
case L = 'l'; case ML = 'ml';
case PIECE = 'piece';

    public function family(): string
    {
        return match ($this) {
            self::KG, self::G => 'mass',
            self::L, self::ML => 'volume',
            self::PIECE => 'unit',
        };
    }

    public function toBaseFactor(): float
    {
        return match ($this) {
            self::KG => 1000.0, self::G => 1.0,
            self::L => 1000.0,  self::ML => 1.0,
            self::PIECE => 1.0,
        };
    }

}
Rules: each ingredient declares one baseUnit (g, ml, or piece). stockQty is always in that base unit. Recipe lines keep their authoring unit (250 g, 0.5 kg, 2 pièces) and a UnitConverter translates to base at decrement time. Conversion across families (g → ml) throws IncompatibleUnitException; it never guesses a density. Forms show the recipe unit but persist both the raw line and nothing else — conversion happens in the service, so rounding lives in one tested place.

1.4 Mermaid diagram (paste into the data model doc)
erDiagram
CATEGORY ||--o{ DISH : contains
DISH ||--o{ RECIPE_ITEM : "has recipe"
INGREDIENT ||--o{ RECIPE_ITEM : "used in"
SUPPLIER ||--o{ INGREDIENT : supplies
BASE_PREPARATION ||--o{ PREPARATION_ITEM : composed_of
INGREDIENT ||--o{ PREPARATION_ITEM : "used in"
DISH ||--o{ DISH_PREPARATION : uses
BASE_PREPARATION ||--o{ DISH_PREPARATION : "used by"
MENU ||--o{ MENU_COMPONENT : "has slots"
DISH ||--o{ MENU_COMPONENT : eligible_in
RESTAURANT_ORDER ||--o{ ORDER_ITEM : contains
DISH ||--o{ ORDER_ITEM : ordered_as
MENU ||--o{ ORDER_ITEM : ordered_as
ORDER_ITEM ||--o{ ORDER_ITEM : "menu choice children"
USER ||--o{ RESTAURANT_ORDER : takes
INGREDIENT ||--o{ STOCK_MOVEMENT : tracks
ORDER_ITEM ||--o{ STOCK_MOVEMENT : causes
PHYSICAL_INVENTORY ||--o{ INVENTORY_LINE : contains
INGREDIENT ||--o{ INVENTORY_LINE : counted_as

    CATEGORY { int id PK " " string name UK " " string slug UK " " int sortOrder " " }
    DISH { int id PK " " string name " " string slug UK " " int priceSellCents " " bool isActive " " bool isAvailable " " string allergenStatus " " }
    MENU { int id PK " " string name " " int priceCents " " bool isActive " " }
    MENU_COMPONENT { int id PK " " string course "STARTER|MAIN|DESSERT" int position " " }
    INGREDIENT { int id PK " " string name UK " " string baseUnit "g|ml|piece" decimal stockQty "base unit" decimal alertThreshold " " int purchasePriceCents "per base unit" string barcode UK "nullable" }
    SUPPLIER { int id PK " " string name " " string email "nullable" string phone "nullable" }
    RECIPE_ITEM { int id PK " " decimal quantity " " string unit " " }
    BASE_PREPARATION { int id PK " " string name UK " " decimal batchQty " " string batchUnit " " }
    PREPARATION_ITEM { int id PK " " decimal quantity " " string unit " " }
    DISH_PREPARATION { int id PK " " decimal quantity " " string unit " " }
    STOCK_MOVEMENT { int id PK " " string type "IN|OUT_SERVICE|OUT_LOSS|ADJUST" decimal qtyBase "signed" int unitCostCents "snapshot, nullable" datetime createdAt " " }
    RESTAURANT_ORDER { int id PK " " string number UK " " int tableNumber " " string status " " datetime createdAt " " }
    ORDER_ITEM { int id PK " " int qty " " int unitPriceCents "snapshot" int unitCostCents "snapshot" string status " " datetime decrementedAt "nullable" }
    PHYSICAL_INVENTORY { int id PK " " string status "DRAFT|VALIDATED" datetime createdAt " " datetime validatedAt "nullable" }
    INVENTORY_LINE { int id PK " " decimal theoreticalQty " " decimal countedQty "nullable" decimal variance "computed" }
    USER { int id PK " " string email UK " " json roles " " string displayName " " }

1.5 Fixtures strategy (DoctrineFixturesBundle + Faker)
One fixture class per group, wired with DependentFixtureInterface and addReference/getReference:

SupplierFixtures — 3 Moroccan-flavored suppliers (e.g. "Sous-Massa Primeurs", "Atlantic Fish Agadir", "Elite Dairy & Sec").
IngredientFixtures — 55+ ingredients across families (vegetables, meat/fish, dairy, dry goods, spices, oils), each with base unit, realistic stock, threshold, purchase price, and barcodes on ~15 packaged goods for the OFF demo.
PreparationFixtures — 5 base preparations (tomato sauce, pizza dough, fish fumet, chermoula, crème pâtissière) with PreparationItem lines.
DishFixtures — 22 dishes across 5 categories (starters, tagines/grills, fish, pizzas, desserts), each with price, 3–8 recipe lines mixing direct ingredients and preparations.
MenuFixtures — 2 menus (lunch formula, evening formula) with course slots pointing at eligible dishes.
UserFixtures — 1 manager, 2 kitchen, 3 servers with known demo passwords.
OrderFixtures — 30 past orders (yesterday/last week, SERVED/PAID) for dashboard stats plus 3 open orders for the live demo.
Keep AppFixtures as an orchestrator only. Use fakerphp/faker with the fr_FR locale for names, and fixed barcodes (e.g. 3017620422003) that exist in Open Food Facts so Level 4 demos deterministically.

---

SECTION 2 — Business rules, concurrency & testing (Niveau 2)
2.1 Atomic stock decrement
Design: an explicit service, not a Doctrine listener, so the transaction boundary is visible and testable. Decrement happens exactly once, on the transition to SERVED.

// src/Service/StockDecrementer.php
final class StockDecrementer
{
public function \_\_construct(
private EntityManagerInterface $em,
private UnitConverter $converter,
private CostCalculator $costs,
) {}

    public function decrementFor(OrderItem $item): void
    {
        if ($item->getStatus() !== OrderItemStatus::SERVED || $item->getDecrementedAt()) {
            return; // idempotent: never double-decrement
        }
        $this->em->wrapInTransaction(function () use ($item) {
            $needs = $this->explodeNeeds($item); // ingredientId => qty in base unit
            $ingredients = $this->lockAll(array_keys($needs)); // PESSIMISTIC_WRITE
            foreach ($needs as $id => $qty) {
                $ing = $ingredients[$id];
                if ($ing->getStockQty() < $qty) {
                    throw new InsufficientStockException($ing, $qty);
                }
                $ing->setStockQty($ing->getStockQty() - $qty);
                $this->em->persist(new StockMovement(
                    ingredient: $ing, type: MovementType::OUT_SERVICE,
                    qtyBase: -$qty, orderItem: $item,
                    unitCostCents: $ing->getPurchasePriceCents(),
                ));
            }
            $item->setDecrementedAt(new \DateTimeImmutable());
        });
    }

}
explodeNeeds walks direct RecipeItem lines plus DishPreparation → PreparationItem lines (scaled by portion), converting every line to the ingredient's base unit. Children of a menu OrderItem are exploded individually. Locking uses $em->find(Ingredient::class, $id, LockMode::PESSIMISTIC_WRITE) inside the transaction; MySQL 8 SELECT … FOR UPDATE serializes concurrent servings of the same ingredient. unitCostCents is snapshotted on each movement, which feeds Q1.

2.2 Dish availability
AvailabilityChecker::refresh(Dish) computes the servings possible from current stock (minimum over all exploded needs) and sets the denormalized isAvailable flag. It runs after every stock mutation (serve, loss entry, inventory validation) for affected dishes only, via a small StockChangedEvent + subscriber. Ordering validates against the live computation, not just the flag, so a race between two servers still fails safe with a 422 and a clear message. The flag exists only to keep menu listing queries fast.

2.3 Physical inventory with écarts
Flow: manager opens an inventory → one InventoryLine per ingredient with theoreticalQty snapshotted from current stock. Staff enters countedQty per line. On validation, inside one transaction with pessimistic locks: variance = counted − theoretical; a StockMovement of type ADJUSTMENTPOSITIVE/ADJUSTMENTNEGATIVE records the variance; stock is set to the counted value; the inventory flips to VALIDATED and becomes immutable (a voter denies further edits). The validation screen shows the écarts table with per-line variance valorized at current unit cost, plus the total shrinkage in MAD.

2.4 Answers to the 5 "Questions à trancher" (for the decisions log)
Q1 — Historical cost vs. evolving purchase prices. No: served dishes keep their cost. OrderItem.unitCostCents and each movement's unitCostCents snapshot the price at serving time, so past margins are immutable accounting facts. Live dish cost is recomputed from current purchase prices for today's margin view. Justification: the manager needs both a truthful history and a current signal; recomputing history would rewrite what was actually earned.
Q2 — Losses (breakage, expiry, kitchen errors). Dedicated movement types OUTLOSS, OUTEXPIRED, OUTBREAKAGE, OUTERROR, each requiring a reason, quantity, and the declaring user. Never a silent adjustment. Justification: typed losses produce an actionable waste report (what, how much, why) instead of unexplained shrinkage, and Unmapped losses stay visible in inventory écarts.
Q3 — Composite menus vs. standalone dishes. A menu is not a dish. Menu + MenuComponent slots (starter/main/dessert with eligible dishes) model the formula; at order time the server picks one dish per slot and the system stores a parent OrderItem (menu price) with child items (chosen dishes, zero price, kitchen tickets). Cost = sum of chosen dishes' costs. Justification: choice, fixed pricing, and per-course kitchen tickets cannot live on a single dish row without hacks.
Q4 — Negative stock. Forbidden for service flows: ordering an unavailable dish and serving without stock are both blocked with explicit errors. Only a validated physical inventory can set stock to its counted value (which may legitimately correct an over-declared stock downward, never below zero — counted quantities are validated ≥ 0). Justification: negative stock hides theft, waste, and data errors; blocking forces rupture visibility and the "suggestions de réapprovisionnement" dashboard stays truthful.
Q5 — Missing or inconsistent allergen data. Tri-state per dish: VERIFIED (all packaged ingredients resolved in OFF), PARTIAL, UNKNOWN. The public menu shows resolved allergens plus a visible badge "allergènes non vérifiés — ask staff" whenever data is incomplete, and the manager gets an alert queue of dishes to verify manually with an override field. Justification: an empty allergen list reads as "safe", which is dangerous; explicit uncertainty plus a human override loop is the only responsible default.
2.5 PHPUnit / WebTestCase strategy
Base: symfony/test-pack with a dedicated MySQL test database (DATABASE_URL override in .env.test), DAMA bundle optional; otherwise rebuild schema per test class. Priority cases:

| Test | Type | Asserts | |---|---|---| | Serving decrements every ingredient incl. preparations | Kernel | stock deltas, one movement per ingredient, idempotent second call | | Serving with insufficient stock throws, nothing persists | Kernel | exception, zero movements, stock unchanged | | Ordering unavailable dish rejected | Web | 422 + message | | Availability flips back after restock | Kernel | flag false → true | | Inventory validation applies variances atomically | Kernel | stock = counted, adjustment movements, status VALIDATED | | Validated inventory is immutable | Web | edit denied | | Menu order creates parent + children, cost = sum | Kernel | structure + margin math | | Loss entry creates typed movement, reduces stock | Web | type + reason persisted | | Concurrent servings don't oversell (2 parallel requests) | Kernel/Web | one succeeds or both consistent, stock never negative |

Example kernel test skeleton:

final class StockDecrementerTest extends KernelTestCase
{
public function testServingDecrementsStockOnce(): void
{
self::bootKernel();
// load fixtures, serve item, assert stock + movements,
// serve again, assert no further movement
}

    public function testInsufficientStockRollsBack(): void
    {
        $this->expectException(InsufficientStockException::class);
        // ... assert stock unchanged in a fresh EntityManager
    }

}
Target: 15–20 tests, all green, run via php bin/phpunit. This directly serves the 10 "Tests automatisés" points.

---

SECTION 3 — Product features & external API (Niveaux 3 & 4)
3.1 RBAC
Roles: ROLESERVER, ROLEKITCHEN, ROLEMANAGER (manager inherits all via rolehierarchy). Core of the security config:

security:
role_hierarchy:
ROLE_MANAGER: [ROLE_SERVER, ROLE_KITCHEN]
access_control: - { path: ^/kitchen, roles: ROLE_KITCHEN } - { path: ^/service, roles: ROLE_SERVER } - { path: ^/manager, roles: ROLE_MANAGER } - { path: ^/inventory, roles: ROLE_MANAGER }
Voters: OrderVoter (servers edit only their open orders; kitchen advances item status; manager cancels), InventoryVoter (only manager validates; nobody edits a VALIDATED inventory), DishVoter (manager manages the card; others read). Voters carry the fine-grained rules; access_control carries the coarse ones. Demo accounts: manager@resto.ma, cuisine@resto.ma, serveur@resto.ma (password in the install guide and fixtures only, never in git-tracked config).

Core routes: /menu (public card), /service/orders + /service/orders/{id} (taking), /kitchen (KDS board), /manager + /manager/margins + /manager/stock (dashboards), /inventory/{id} (count + validate).

3.2 UI & dashboards (Twig + Tailwind + Stimulus/Turbo)
Server ordering UI (/service): table selector, category tabs, dish cards with availability badges, cart drawer with quantities and menu-choice modals, one "Send to kitchen" action. Stimulus cart controller, Turbo Frames per category so the ticket updates without reloads.
Kitchen display (/kitchen): three columns PENDING → IN_PREPARATION → SERVED with elapsed-time badges turning red past 15 min, big touch-friendly buttons, auto-refresh every 10 s via a Stimulus refresh controller (Turbo Stream upgrade if time allows). Serving an item calls the decrement service; failures surface as an inline rupture alert naming the missing ingredient.
Manager dashboard (/manager): margin per dish (sell price − live computed cost, with % and trend vs. last 7 days), top-10 best sellers from served items, low-stock and reorder suggestions (stock < threshold, sorted by days of cover computed from recent consumption), waste totals by loss type. Queries in a StatsRepository with DQL aggregations, cached 5 min.
Keep one Tailwind layout, server-rendered Twig, zero SPA framework: fastest to build and easiest to demo reliably.

3.3 Open Food Facts integration (Level 4)
The OFF client design:

final class OpenFoodFactsClient
{
public function \_\_construct(
private HttpClientInterface $http, // symfony/http-client
private CacheInterface $offCache, // 7-day TTL pool
) {}

    /** @return array{allergens: string[], status: 'found'|'missing'|'error'} */
    public function fetchByBarcode(string $barcode): array
    {
        return $this->offCache->get('off_'.$barcode, function () use ($barcode) {
            $res = $this->http->request('GET',
                "https://world.openfoodfacts.org/api/v2/product/{$barcode}.json",
                ['timeout' => 5]);
            if (200 !== $res->getStatusCode()) {
                return ['allergens' => [], 'status' => 'error'];
            }
            $data = $res->toArray(false);
            $tags = $data['product']['allergens_tags'] ?? null;
            if ('success' !== ($data['status'] ?? null) || null === $tags) {
                return ['allergens' => [], 'status' => 'missing'];
            }
            return ['allergens' => $tags, 'status' => 'found'];
        });
    }

}
An AllergenSyncService resolves each ingredient barcode nightly or on demand from the manager screen, stores tags on Ingredient.offAllergens, and rolls them up to Dish with the VERIFIED/PARTIAL/UNKNOWN tri-state from Q5. Fallbacks: missing → "not in OFF" badge + manual entry field; error/timeout → keep last cached value, retry later, never blank the display. Tests use MockHttpClient with recorded JSON fixtures so the suite never hits the network.

---

SECTION 4 — Deployment & AI trace methodology (Niveau 5 & bonus)
4.1 Docker setup
Recommended: FrankenPHP (PHP + Caddy in one image, Symfony's official path) + MySQL 8. Two files at repo root: the compose file and the Dockerfile.

# compose.yaml

services:
app:
build: .
ports: ["8080:80"]
environment:
DATABASE_URL: mysql://resto:resto@db:3306/resto?serverVersion=8.0
APP_ENV: prod
depends_on:
db: { condition: service_healthy }
volumes: ["./var:/app/var"]

db:
image: mysql:8.0
command: --default-authentication-plugin=mysql_native_password
environment:
MYSQL_ROOT_PASSWORD: root
MYSQL_DATABASE: resto
MYSQL_USER: resto
MYSQL_PASSWORD: resto
volumes: ["db-data:/var/lib/mysql"]
healthcheck:
test: ["CMD", "mysqladmin", "ping", "-h", "localhost"]
interval: 5s, timeout: 3s, retries: 20

volumes: { db-data: {} }
FROM dunglas/frankenphp:1-php8.2-bookworm
WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction \
 && php bin/console cache:warmup --env=prod
ENTRYPOINT ["sh", "-c", "php bin/console doctrine:migrations:migrate --no-interaction \
 && php bin/console doctrine:fixtures:load --no-interaction --env=prod \
 && frankenphp run --config /etc/caddy/Caddyfile"]
One command must boot everything: docker compose up --build. Migrations and demo data apply automatically at container start (fixtures in prod here are the demo dataset, gated behind an explicit env flag in your entrypoint if you prefer). Verify on a clean machine: clone, docker compose up, open http://localhost:8080, log in with demo accounts.

4.2 Install guide outline
Prerequisites: Docker 24+, 4 GB RAM, ports 8080 free; no local PHP/MySQL needed.
Clone + cp .env.example .env (reference the env template, secrets-free).
docker compose up --build -d, then how to follow logs and confirm the healthcheck.
Demo accounts table + what to click first (service → kitchen → manager).
Local-dev variant: composer install, symfony serve, MySQL via docker compose up db.
Troubleshooting: port conflict, var/ permissions, resetting the DB (docker compose down -v), OFF offline behavior.
Rendu checklist pointer: project readme (levels reached, what works, gaps), PDF note, email to pfe@educationmedia.ma.
4.3 AI traces readme template
Per the bonus section of the challenge process, the ZIP must contain raw traces plus a short readme. Template:

# AI usage traces — Sujet 2 Restaurant

## Tools used

| Tool                | Used for                                 |
| ------------------- | ---------------------------------------- |
| <assistant + model> | <e.g. entity scaffolding, DQL review>    |
| <IDE agent>         | <e.g. fixture generation, test drafting> |

## Archive map

- `conversations/` — exported chats, chronological (`01-bootstrap.md`, …)
- `agent-config/` — agent/skill configs used, if any
- `prompts/` — notable prompts kept verbatim + what they produced
- (No API keys, passwords, or personal data — verified before zipping.)

## 3 lessons learned

1. **Where AI saved time:** … (e.g. fixtures + admin CRUD, with approximate hours)
2. **Where AI was wrong:** … (e.g. quoted-table Order mapping, float money, cross-unit conversion)
3. **How I caught it:** … (e.g. PHPUnit red, MySQL error on migrate, manual serve-flow test)
   Start logging now: export each session at the end of the day into ai-traces/prompts/, and record catches while fresh. The bonus rewards demonstrated critical thinking, not volume.

---

Suggested commit rhythm for the remaining hours: bootstrap → entities+migration → fixtures → decrement+availability → inventory → tests green → roles+UI → OFF → Docker+docs, pushing after each. Keep history intact (no rebase or force-push on main), and finish with the project readme honestly listing levels reached and known gaps.

00-demarche.md
Document · MD

sujet-2-restaurant.md
Document · MD

composer.json
Document · JSON

MODELE.md
Document · MD

DECISIONS.md
Document · MD

INSTALL.md
Document · MD
