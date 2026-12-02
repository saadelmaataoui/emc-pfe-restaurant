# Slice 1B — Entities, Migration & Fixtures

Date: 2026-12-02 (headless agent run, deadline 22:00 Morocco time)
Scope: MySQL setup attempt, 2 new enums, 7 new entities, 2 entity updates,
initial migration, 7 fixture classes, offline validation.

## 1. Database setup — BLOCKED, workaround applied

- Docker is installed but the sandbox denies access to `/var/run/docker.sock`
  (and `require_escalated` needs human approval, which is disabled) → no
  `mysql:8.0` container possible from this session.
- Local `mysqld` binaries are actually MariaDB 13.1. A userspace
  `mariadb-install-db` into `/tmp/maria-resto` succeeded, but `mariadbd`
  aborts with `Can't start server : UNIX Socket : Operation not permitted`
  (sandbox blocks AF_UNIX entirely; both `/tmp` and workspace socket paths
  fail, while the TCP listener itself binds fine). MariaDB/MySQL offer no
  supported TCP-only mode, so no live server could run.
- Consequence: `make:migration` (diff needs a live connection),
  `doctrine:migrations:migrate` and `doctrine:fixtures:load` could NOT run
  here. First command to run on any machine with MySQL 8 (see §6).
- Still configured: `.env.local` (gitignored, verified via `git check-ignore`)
  with `DATABASE_URL=mysql://resto:resto@127.0.0.1:3306/resto?serverVersion=8.0&charset=utf8mb4`
  + dev-only `APP_SECRET`; `.env.example` filled (no secrets, committed).

## 2. Files written

Enums: `src/Enum/Course.php` (STARTER/MAIN/DESSERT),
`src/Enum/OrderStatus.php` (OPEN/SENT_KITCHEN/PARTIALLY_SERVED/SERVED/PAID/CANCELLED).
Entities: `User` (UserInterface + PasswordAuthenticatedUserInterface, table
`app_user`), `Menu`, `MenuComponent`, `RestaurantOrder` (table
`restaurant_order`, `orderRef` property to dodge the ORDER keyword),
`OrderItem` (dish/menu nullable, self-referencing parent/children),
`PhysicalInventory`, `InventoryLine`.
Updated: `Dish` (+`orderItems` inverse), `Ingredient` (+`inventoryLines` inverse).
Migration: `migrations/Version20261202070000.php` — 15 CREATE TABLE + 18 FK
constraints, SQL transplanted verbatim from `doctrine:schema:create --dump-sql`
on MySQL80Platform (serverVersion pinned, runs without a connection).

## 3. Fixtures (ordered via DependentFixtureInterface)

SupplierFixtures (3) → IngredientFixtures (56, refs `ingredient-<slug>`) →
PreparationFixtures (5) → DishFixtures (5 categories + 23 dishes, 146 recipe
lines incl. preparations) → MenuFixtures (2 formulas, starter/main/dessert
slots) → UserFixtures (4 demo accounts, bcrypt `demo1234`) → OrderFixtures
(33 orders: 24 PAID + 4 SERVED + 2 CANCELLED + 3 live, 80 item rows, menu
parents with 3 chosen-dish children, price/cost snapshots).
Barcodes: 1 verified-real OFF code (Nutella `3017620422003`, allergens
milk/nuts/soybeans confirmed via API 2026-12-02) + 12 generated
checksum-valid EAN-13 (611 prefix) marked UNVERIFIED in code comments.

## 4. Verification (all green, no live DB)

- `php -l`: 11 entity/enum files + migration + 8 fixture files — no errors.
- `doctrine:schema:validate --skip-sync`: `[OK] The mapping files are correct.`
- `doctrine:schema:create --dump-sql`: 15 CREATE TABLE, MySQL 8 dialect
  (AUTO_INCREMENT, JSON, DATETIME, utf8mb4) — source of the migration SQL.
- In-memory probe `/tmp/fixture-smoke-1b.php` (kept OUT of the repo): runs all
  7 fixtures through the real `ReferenceRepository` with a fake ObjectManager —
  20/20 PASS (counts, uniqueness, recipe/menu/order integrity, EAN checksums,
  bcrypt verify). Two probe-only stubs needed: ClassMetadata + UnitOfWork.

## 5. Decisions recorded in docs/DECISIONS.md

Int-cent rounding of purchase prices, OrderStatus lifecycle, offline migration
rationale, fixture barcode policy (see journal section "Slice 1B").

## 6. To run with MySQL 8 (user/CI)

```bash
docker compose up -d db   # or any MySQL 8 on 127.0.0.1:3306 with db/user resto
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php bin/console doctrine:schema:validate   # mapping + sync, both must be OK
```

## 7. Follow-up run — MySQL connection fix (same day)

Reported symptom on the host: `SQLSTATE[HY000] [1045] Access denied for
user 'resto'@'localhost'` → server reachable, but credentials mismatch
(`.env.local` still had the old `resto:resto` password).

Fix applied in repo:
- `.env.local` now uses `mysql://resto:restosecret@127.0.0.1:3306/resto?...`
  (TCP, database `resto`, user `resto`, password `restosecret`), with the
  matching `docker run` command documented in its header comment.
- `.gitignore` confirmed: `/.env.local` line 3 (+ `/.env.local.php`,
  `/.env.*.local`) — never committed.

Command outcomes from this sandbox:
- `doctrine:schema:validate --skip-sync` → `[OK] The mapping files are correct.`
- `doctrine:migrations:migrate` → `SQLSTATE[HY000] [2002] Connection refused`
- `doctrine:fixtures:load` → `SQLSTATE[HY000] [2002] Connection refused`

Why still refused here: this sandbox additionally isolates loopback per
command launch (proxy-only private network namespace, confirmed by runtime
notice), so no server started in one call is reachable from the next; Docker
remains socket-blocked and escalation is disabled. The container therefore
must be started on the host. Exact host sequence:

```bash
docker run -d --name emc-mysql -p 3306:3306 \
  -e MYSQL_ROOT_PASSWORD=rootsecret \
  -e MYSQL_DATABASE=resto -e MYSQL_USER=resto -e MYSQL_PASSWORD=restosecret \
  mysql:8.0
until docker exec emc-mysql mysqladmin ping -hresto -prestosecret 2>/dev/null; do sleep 2; done
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php bin/console doctrine:schema:validate
```

Note: with the corrected password, the original 1045 error must disappear;
if it persists, the running server was initialized with different
credentials → recreate the container (or `ALTER USER`) rather than editing
app config.
