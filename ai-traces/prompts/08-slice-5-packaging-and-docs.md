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

## 6. Known unverified item (stated, not hidden)

The Docker image was NOT build-tested: this sandbox cannot reach the Docker
daemon (socket blocked, escalation disabled). `Dockerfile`/`compose.yaml`/
nginx conf follow official recipes and passed every static check available
(YAML parse, shell syntax, extension/command review), but the first
`docker compose up --build` MUST run on a Docker-capable host before the
22:00 rendu — see INSTALL.md §2 + troubleshooting.
