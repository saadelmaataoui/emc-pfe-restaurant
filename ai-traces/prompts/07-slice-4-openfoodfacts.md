# Slice 4 — Open Food Facts Allergen Sync & 3-State Workflow

Date: 2026-12-02 (headless agent run, deadline 22:00 Morocco time)
Scope: OFF client + sync service + console command + manager/menu wiring +
tests; suite 27/27 green; live sync proven on dev (1 resolved, 12 missing,
0 errors).

## 1. New production files

- `src/Service/OpenFoodFactsClient.php` — `HttpClientInterface` + `CacheInterface`,
  5 s timeout, mandatory OFF User-Agent, per-outcome TTLs (found 7 d, missing
  1 d, error 5 min). Returns `{allergens: list<string>, status}` with tag
  suffixes normalized (`en:milk` → `milk`). Classification, all verified
  against the live API: 200 + non-empty `allergens_tags` → found; **404** or
  `status: 0` or empty tags → missing (unverified, never "allergen-free");
  429/503 + transport failures → retried (3 attempts, `Retry-After` honoured
  capped at 10 s, else linear back-off), then `error` with previous data kept.
  Never throws for API problems.
- `src/Service/AllergenSyncService.php` — `syncIngredient` (resolved/missing/
  errors/skipped; French labels via map with prettified fallback; errors keep
  old data), `refreshDish` (Q5 tri-state over *packaged* coverage: VERIFIED =
  all barcoded resolved, PARTIAL = some, UNKNOWN = none or no barcode at all;
  sorted union cache), `syncAll` (ingredients + all dishes, one flush,
  400 ms pacing between HTTP-able syncs).
- `src/Command/SyncAllergensCommand.php` — `app:sync-allergens [--barcode=]`
  with summary output; single-barcode mode errors cleanly on unknown code.
- Manager wiring: POST `manager/dishes/sync-allergens` button + per-dish
  tri-state badges with labels (`dishes.html.twig`); barcode + OFF sync state
  columns (`stock.html.twig`). Public `/menu` already rendered the tri-state
  (Slice 3) — now fed with real synced data, no change needed.

## 2. Tests — 27 tests, 108 assertions, ALL GREEN (live MySQL 8.0.46)

- `tests/Unit/Service/OpenFoodFactsClientTest.php` (9 tests): tag
  normalization, `status: 0` / 404 / empty-tags → missing, 500 → error,
  transport → error after 3 attempts, 429 → retry-then-found, persistent
  429 → error after exactly 3 attempts, cache hit on second call.
- `tests/Integration/Service/AllergenSyncServiceTest.php` (5 tests,
  KernelTestCase + MockHttpClient): resolved/missing/skipped ingredient
  outcomes with French labels, VERIFIED/PARTIAL/UNKNOWN dish tri-state on
  purpose-built dishes, `syncAll` summary `1/12/0/43`.
- `php bin/phpunit` → OK (27 tests, 108 assertions); `php -l` clean on all
  of `src/` + `tests/`; `lint:twig` valid.

## 3. Live proof on dev (tunnel sessions)

- `app:sync-allergens --barcode=3017620422003` → resolved; DB shows
  `["Lait", "Fruits à coque", "Soja"]` + timestamp (Symfony HttpClient honors
  the sandbox egress proxy — proven, not assumed).
- Full `app:sync-allergens` → **1 resolved, 12 missing, 0 errors, 43 skipped**;
  dishes: 22 UNKNOWN + 1 PARTIAL (`Crêpe Nutella` with sorted French cache).

## 4. Three real API behaviors discovered empirically (all now handled)

1. Unknown barcodes return **HTTP 404** (`{"status":0,"product not found"}`),
   not 200 — first sync misclassified all 12 as errors; fixed + regression test.
2. OFF throttles bursts hard: measured 4× 404 then a 429 storm on 15 rapid
   hits (curl-confirmed), plus per-barcode PHP probe showing fast failures
   after ~8 hits. Fixed with 400 ms pacing + retry-with-`Retry-After`.
   Note: sandbox egress IP is shared, so throttle budget varies run to run —
   the retry path, not luck, is what makes sync reliable.
3. `MockHttpClient::getRequestsCount()` does NOT count callbacks that throw —
   transport-retry test counts invocations directly instead.

## 5. Follow-ups (out of Slice 4 scope)

- Manager manual allergen override per dish (promised by Q5 decision text):
  needs an `allergensManual` field + migration + form — not implemented.
- Fresh-produce allergens (fish, milk…) are out of scope: tri-state covers
  packaged/barcoded ingredients only; dishes without barcodes stay UNKNOWN
  (safe default, documented in code).
- `/tmp` helpers (`mysql_relay.py`, `mysql_session.py`, probes) were rewritten
  again this run — `/tmp` wipes between headless sessions.
