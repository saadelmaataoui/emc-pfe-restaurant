# Slice 5 — Container Setup, Project Documentation & AI Traces

Date: 2026-12-02 (headless agent run, deadline 22:00 Morocco time)
Scope: `Dockerfile` + `compose.yaml` + docs (`README`, `INSTALL`) + AI traces
hygiene + full validation battery (lint, 27/27 phpunit, mapping OK).

## 1. Container stack (new files)

- `Dockerfile` — `php:8.5-fpm-bookworm` (matches local PHP 8.5.13, per the
  LISEZMOI lesson on the 8.2 mismatch), extensions `pdo_mysql intl opcache zip
  mbstring`, Composer 2 layer, deps incl. dev (fixtures ARE the demo dataset),
  `var/` writable for www-data, entrypoint + `php-fpm`.
- `compose.yaml` — full rewrite (replaces the flex postgres recipe): `app`
  (build), `web` (`nginx:alpine`, **8080→80**, bind-mounted `public/` + nginx
  conf), `db` (`mysql:8.0`, **3307→3306** — host 3306 deliberately avoided,
  local MariaDB conflict; same 3307 native runs use). Healthcheck + `depends_on`.
- `docker/nginx/default.conf` — standard Symfony front-controller snippet.
- `docker/entrypoint.sh` (`sh -n` clean) — waits for MySQL, migrates, loads
  fixtures ONLY on empty DB (dish count check; never wipes on restart).
- `.dockerignore` — var/, vendor/, .git, `.env.local*`, caches.
- Credentials: `${VAR:-dev-default}` everywhere (`restosecret`, `rootsecret`,
  `dev-secret-change-in-production`), labeled dev-only in file header +
  INSTALL.md. No production secrets committed.

## 2. Env fixes (tracked files)

- `.env` — active `DATABASE_URL` switched postgres → MySQL dev default
  (`resto:restosecret@127.0.0.1:3307/resto`), so a fresh clone without
  `.env.local` still targets the documented stack.
- `.env.test` — dbname `resto_test` → `resto`: `doctrine.yaml` appends the
  `_test` suffix, so the old value resolved to nonexistent `resto_test_test`
  and broke host phpunit runs. Now resolves to `resto_test` (+ explanatory
  comment). `.env.local` untouched (untracked, already correct).

## 3. Documentation

- `README.md` (was empty) — stack table, 16-entity map, 8 domain rules
  (cents, base units, atomic decrement, reactive availability, inventory,
  typed losses, RBAC, OFF tri-state), route table, demo accounts, slice
  history, 6 honest limitations.
- `INSTALL.md` (was empty) — Docker flow (`compose up --build`, entrypoint
  behavior, demo logins, useful commands, env vars), native flow (extensions,
  `.env.local`, migrate, fixtures with purge warning, serve, OFF sync), tests
  (`resto_test` provisioning incl. root-grant note, expected `OK (27, 108)`),
  troubleshooting matrix (1045, 2002, ports, OFF 429, suffix gotcha).
- `ai-traces/LISEZMOI.md` — additive update only: headless-agent row in tools,
  real archive map (01, 03–08, no 02), precise secrets section (no prod
  secrets/keys/PII; demo-local credentials + fictional fixtures declared),
  clearly-marked "compléments" lessons (user's own 3 lessons untouched).

## 4. Hygiene audit (2026-12-02)

- `grep` sweep: no private keys, tokens, API keys, or personal e-mails in
  tracked files or `ai-traces/` (only `*@resto.ma`/demo + public challenge
  contact + fictional supplier domains).
- Machine paths anonymized: `/home/saad` → `~` in `ai-traces/` (one file hit).
- Dev-default credentials (`restosecret`, `rootsecret`, `demo1234`) kept BY
  DESIGN in compose/`.env`/fixtures/INSTALL: they are the documented local
  demo configuration the challenge requires (working defaults + demo logins),
  not secrets. `.env.local` stays untracked (verified in `.gitignore`).

## 5. Validation battery (all green, live MySQL 8.0.46 where applicable)

- `php -l` sweep over `src/` + `tests/` — clean.
- `doctrine:schema:validate --skip-sync` — mapping OK.
- `php bin/phpunit` via tunnel — OK (27 tests, 108 assertions).
- `compose.yaml` — parses as valid YAML; services app/db/web; ports
  `3307:3306` + `8080:80` confirmed programmatically.
- `docker/entrypoint.sh` — `sh -n` clean.

## 6. Follow-up fix — stale `compose.override.yaml` (same day)

Symptom on host: `docker compose up -d --build` failed with
`service "database" has neither an image nor a build context specified`.
Root cause: a leftover `compose.override.yaml` from the Symfony Flex postgres
recipe (7 lines, declaring only `services.database.ports: ["5432"]`) was
auto-merged by Compose with the Slice 5 `compose.yaml`, materializing a
`database` service with neither image nor build. It was NOT the Slice 5 file
(services `app`/`web`/`db`, MySQL 8 already correct) that was at fault.
Fix: deleted the stale override (it contributed nothing but the postgres port
mapping); deliberately did NOT add `image: mysql:8.0` to a `database` service,
which would have created a duplicate second database container next to `db`.
Verified with `docker compose config` (works offline, no daemon needed):
exit 0, services `app` (build `.`), `db` (`mysql:8.0`, healthcheck, env),
`web` (nginx, 8080). Reproduced the exact reported error before the fix with
the same command.

## 7. Follow-up fix — `docker-php-ext-install` race (same day)

Symptom on host: image build failed with
`cp: cannot stat 'modules/*': No such file or directory`, caused by the
parallel `docker-php-ext-install -j"$(nproc)" pdo_mysql intl opcache zip
mbstring` step racing the module install.
Fix in `Dockerfile`: system deps first (single `apt-get` RUN), then strictly
sequential steps — `docker-php-ext-install pdo_mysql`, `intl`, `zip`, and
`docker-php-ext-enable opcache` (opcache ships with PHP: enable, don't
compile) — then apt-lists cleanup. `mbstring` compilation dropped deliberately:
`symfony/polyfill-mbstring` is in `vendor/` and covers it.
Verification from this sandbox: `docker build` / `docker compose up --build`
remain un-runnable here (daemon socket blocked → `permission denied`,
verbatim output captured); statically verified instead — all build inputs
present (`composer.json`/`composer.lock`, `docker/entrypoint.sh`),
`docker compose config` still exit 0, 9 sequential RUN steps. Host must run
`docker compose up -d --build` to confirm the green build before 22:00.

## 8. Follow-up fix — `docker-php-ext-enable opcache` removed (same day)

Symptom on host: `RUN docker-php-ext-enable opcache` failed with
`error: 'opcache' does not exist`. Cause: opcache is already compiled into the
`php:8.5-fpm-bookworm` base image, so there is nothing to enable — the step was
deleted (comment in `Dockerfile` records why). Remaining extension steps stay
strictly sequential: `pdo_mysql`, `intl`, `zip`.
Verification from this sandbox: `docker compose up -d --build` still blocked
here (daemon socket → `permission denied`, verbatim); `docker compose config`
exit 0. Host must run the build to confirm green before 22:00.

## 9. Follow-up fix — host port 3307 conflict (same day)

Symptom on host: `docker compose up -d` failed with
`Bind for 0.0.0.0:3307 failed: port is already allocated` for
`emc-pfe-restaurant-db-1`, because the standalone `emc-mysql8` dev container
already occupies host port 3307 (`docker ps -a` unverifiable from this
sandbox — daemon blocked — but consistent with the dev setup used all day).
Fix in `compose.yaml`: host port is now configurable,
`"${DB_PORT:-3308}:3306"` (default **3308**, documented in the file header);
3307 stays reserved for the standalone native workflow, 3306 untouched
(local MariaDB). The containerized app always uses internal `db:3306`, so the
host port only affects external tools. `INSTALL.md` (§1, §2 note, new
troubleshooting row) and `README.md` (stack table) updated to describe both
workflows + the `DB_PORT` override and the `docker stop emc-mysql8` alternative.
Verification: `docker compose up -d` / `ps` blocked here (daemon socket);
`docker compose config` exit 0 with rendered `published: "3308"` (+ 8080)
proves the mapping. Host must run `docker compose up -d` to confirm.

## 10. Follow-up fix — entrypoint hung on `doctrine:query:sql` (same day)

Symptom on host: `app` never started `php-fpm`, `web` returned 502.
Root cause: `docker/entrypoint.sh` readiness loop called
`php bin/console doctrine:query:sql "SELECT 1"`, a command that does not exist
in DoctrineBundle — proven here via `bin/console list --raw`, which shows
`dbal:run-sql` and no `doctrine:query:sql`. The `until` loop therefore never
exited. Fix: loop now uses the real `dbal:run-sql "SELECT 1"` (same command
already used by the fixtures-emptiness check and all day in tunnel sessions).
Verified from sandbox: `sh -n` clean; command-existence proof above; `docker
compose restart app` and HTTP checks remain host-only (daemon blocked; note a
curl 502 from inside the sandbox is the egress proxy's answer, not the app's —
meaningless). Host: `docker compose up -d --build`, then expect 200/302 on
`http://localhost:8080/` and `/menu`.

## 11. Known unverified item (stated, not hidden)

The Docker image was NOT build-tested: this sandbox cannot reach the Docker
daemon (socket blocked, escalation disabled). `Dockerfile`/`compose.yaml`/
nginx conf follow official recipes and passed every static check available
(YAML parse, shell syntax, extension/command review), but the first
`docker compose up --build` MUST run on a Docker-capable host before the
22:00 rendu — see INSTALL.md §2 + troubleshooting.
