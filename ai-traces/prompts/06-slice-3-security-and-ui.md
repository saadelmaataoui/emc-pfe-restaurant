# Slice 3 — Security/RBAC & Restaurant Web UI

Date: 2026-12-02 (headless agent run, deadline 22:00 Morocco time)
Scope: login/RBAC, 5 controllers, 15 Twig templates, 3 services,
full HTTP smoke green + existing suite green on live MySQL 8.0.46.

## 1. Security (`config/packages/security.yaml`)

- Entity provider on `App\Entity\User` (email), `form_login` (`/login`,
  `enable_csrf: false` — no security-csrf package in deadline scope),
  logout → `/menu`, `role_hierarchy` (MANAGER inherits SERVER + KITCHEN).
- `access_control`: `/login`, `/menu`, `/` public; `/manager` → MANAGER,
  `/kitchen` → KITCHEN, `/service` → SERVER; controllers additionally carry
  `#[IsGranted]`. Fixture bcrypt hashes verify under the `auto` hasher.
- Verified end-to-end: all 3 demo accounts log in over real HTTP (302 +
  session cookie), anon redirected to `/login`, server gets 403 on `/manager`,
  manager reaches every section (role hierarchy proven).

## 2. New services

- `CostCalculator` — live dish/menu food cost in cents (exploder × current
  purchase prices); feeds margin tables and order-time cost snapshots.
- `StockManager` — `registerPurchase` (IN movement + stock + price update) and
  `registerLoss` (typed OUT_* + mandatory reason, blocked if short), both
  transactional with pessimistic locks.
- `PhysicalInventoryService` — `openInventory` (56-line theoretical snapshot),
  `saveCounts` (locale-tolerant decimals, DRAFT-only), `validate`
  (variance per line, ±ADJUSTMENT movements only for non-zero écarts,
  stock := counted, VALIDATED + timestamp, then immutable).
- `AvailabilityChecker::refreshDishesUsing` (new, needs EntityManager) —
  refreshes every dish impacted by a stock change; called after purchases,
  losses, servings and inventory validations.

## 3. Controllers & templates (Twig + hand CSS, vanilla JS)

- `SecurityController` + `security/login.html.twig`; `HomeController` (`/` → `/menu`).
- `MenuController` (`/menu`, public): categories + availability badges +
  Q5 allergen states (verified list vs "non vérifiés" warning), formulas with
  course slots, live dish search (vanilla JS).
- `ServiceController` (`/service`, SERVER): open-orders board, order creation
  (table + dish quantities + menu formulas with per-course choice selects),
  availability re-checked server-side at submit, price/cost snapshots via
  CostCalculator, send-to-kitchen / pay (only when SERVED) / cancel actions.
- `KitchenController` (`/kitchen`, KITCHEN): 3-column KDS (pending / in
  preparation / recently served) with elapsed times, 20 s meta-refresh,
  start/serve transitions; serve calls StockDecrementer and surfaces
  `InsufficientStockException` as a rupture flash naming the missing
  ingredient, then recomputes order status and dish availability.
- `ManagerController` (`/manager`, MANAGER): dashboard (margin per dish +
  rate, top-10 served, low-stock reorder suggestions, valorized waste by
  type), stock table, purchase/loss forms, full inventory flow
  (open/count/validate with écarts table), dish + menu activation toggles.
- 26 routes total (`debug:router`), no form/CSRF/validator/asset packages:
  manual POST handling + validation, `public/style.css`, zero build step.

## 4. Verification (all green)

- `php -l` on every file under `src/` — clean; `lint:twig` — 15 files valid.
- `php bin/phpunit` via tunnel → OK (13 tests, 73 assertions), unchanged.
- HTTP smoke (`/tmp/http_smoke.py`, php -S + relay + APP_ENV=test, mutations
  in resto_test only) → 18/18 PASS: public carte, redirects, 3 logins, RBAC
  matrix incl. 403, order creation → show with total, kitchen board, all 6
  manager pages + hierarchy access to service/kitchen.
- Inventory probe (`/tmp/probe_inventory.php`) → open 56 lines, +1.000 écart
  valorized at 1 cent, exactly 1 adjustment movement, stock 15001.000.

## 5. Traps hit (harness + framework)

- `/tmp` is wiped between headless sessions: relay/session helpers were
  rewritten this run (repo files unaffected).
- urllib honors the egress proxy even for loopback (502): smoke uses
  `ProxyHandler({})` + `no_proxy` for 127.0.0.1.
- **php -S does not import process env into `$_SERVER`** (unlike CLI), so
  Dotenv ignored the `DATABASE_URL` override (proved via `/_probe`: getenv
  set, `$_SERVER` NULL → app used `.env.test`, connection refused). Fixed
  with a `/tmp/router.php` bridging `getenv()` → `$_SERVER`. Harness-only
  quirk: php-fpm production pools pass env normally.
- Controllers never render after a `wrapInTransaction` failure (EM is
  closed): error paths redirect with flash messages instead.
- Noticed: host `.env.test` now pins `DATABASE_URL` to `.../resto_test`
  directly; combined with `dbname_suffix: _test` the effective test DB may
  become `resto_test_test` — smoke/phpunit runs in this slice overrode
  `DATABASE_URL` explicitly (effective `resto_test`), so results are valid,
  but the committed `.env.test` + suffix interaction should be normalized in
  Slice 5 (either drop the suffix or point `.env.test` at `resto`).

## 6. Follow-ups (out of Slice 3 scope)

- CSRF protection + login rate limiting (needs security-csrf).
- Object-level voters (server owns orders) — currently role-level only.
- Turbo/Stimulus + stock badge polling instead of meta-refresh.
- `AvailabilityCheckerTest` (still missing) and manager-flow WebTestCases.
