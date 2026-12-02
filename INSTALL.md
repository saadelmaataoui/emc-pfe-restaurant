# INSTALL.md — Resto Souss (Sujet 2)

## 1. Prérequis

- **Option Docker (recommandée)** : Docker 24+ avec `docker compose`.
  Aucun PHP/MySQL local requis.
- **Option native** : PHP 8.2+ avec extensions `pdo_mysql`, `intl`, `mbstring`,
  `zip`, `opcache` · Composer 2 · un MySQL 8 accessible.
- Ports hôtes utilisés : **8080** (application) et MySQL sur **3308** (service
  `db` du Compose, configurable via `DB_PORT`) ou **3307** (conteneur standalone
  `emc-mysql8` du workflow natif, §3). Le port 3306 est volontairement évité :
  il héberge souvent déjà un MySQL/MariaDB local.

## 2. Lancement avec Docker (recommandé)

```bash
git clone <url-du-depot> && cd emc-pfe-restaurant
docker compose up --build
```

C'est tout. Au premier démarrage, l'entrypoint :

1. attend MySQL (`db`, healthcheck),
2. applique les migrations (`doctrine:migrations:migrate`),
3. charge les fixtures de démonstration **uniquement si la base est vide**
   (jamais d'écrasement au redémarrage).

Ouvrez ensuite :

- Carte publique : http://localhost:8080/menu
- Connexion équipe : http://localhost:8080/login

Note ports : le MySQL du Compose écoute sur `127.0.0.1:3308` (modifiable via
`DB_PORT=...`), ce qui évite tout conflit avec un `emc-mysql8` standalone
éventuellement déjà présent sur `3307` (workflow natif, §3) ou un MySQL local
sur `3306`. L'application conteneurisée joint toujours la base via l'hôte
interne `db:3306` ; le port hôte ne sert qu'aux outils externes
(`mysql -h127.0.0.1 -P3308 -uresto -p`). Alternative : arrêtez le conteneur
standalone (`docker stop emc-mysql8`) et forcez `DB_PORT=3307` pour retrouver
un port unique.

Comptes de démonstration (mot de passe `demo1234`) :

| Email | Rôle |
|---|---|
| `manager@resto.ma` | Gérant (accès total) |
| `cuisine@resto.ma` | Cuisine |
| `serveur@resto.ma` | Serveur |

Commandes utiles :

```bash
docker compose logs -f app          # voir les logs (migrations, fixtures)
docker compose exec app php bin/console app:sync-allergens   # allergènes OFF
docker compose exec app php bin/phpunit                      # tests (voir §4)
docker compose down                 # arrêter (les données persistent)
docker compose down -v              # tout effacer, repartir de zéro
```

Variables d'environnement optionnelles (défauts de développement entre
parenthèses) : `APP_SECRET` (`dev-secret-change-in-production`),
`MYSQL_PASSWORD` (`restosecret`), `MYSQL_ROOT_PASSWORD` (`rootsecret`).
Ne servent qu'en local ; changez-les pour tout déploiement réel.

## 3. Lancement natif (sans Docker applicatif)

```bash
composer install
```

MySQL 8 : utilisez le service `db` seul (`docker compose up -d db`, exposé sur
`127.0.0.1:3307`) ou votre propre MySQL 8. Puis :

```bash
# 1. Configurer l'accès (fichier NON versionné). La valeur par défaut de .env
#    convient déjà si MySQL écoute sur 127.0.0.1:3307 avec resto/restosecret.
cp .env.example .env.local   # puis ajustez DATABASE_URL si besoin

# 2. Migrer + charger la démo
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction   # PURGE puis recharge !

# 3. Servir + synchroniser les allergènes (optionnel, nécessite internet)
symfony serve --port=8080   # ou : php -S 127.0.0.1:8080 -t public
php bin/console app:sync-allergens
```

Ouvrez http://localhost:8080/menu (mêmes comptes démo que ci-dessus).

## 4. Tests automatisés

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/phpunit
```

Notes :

- Les tests utilisent la base isolée **`resto_test`** (suffixe `_test` configuré
  dans `config/packages/doctrine.yaml`, appliqué à la `DATABASE_URL` de test).
  La base de démo `resto` n'est jamais touchée (vérifié à chaque tranche).
- `doctrine:database:create` exige le privilège `CREATE` : avec l'utilisateur
  `resto` du conteneur, créez la base via root une fois
  (`GRANT ALL ON resto_test.* TO 'resto'@'%'`), ou lancez phpunit avec un
  utilisateur privilégié.
- Attendu : `OK (27 tests, 108 assertions)`.

Autres vérifications utiles :

```bash
php bin/console doctrine:schema:validate            # mapping + synchronisation
php bin/console lint:twig templates                 # syntaxe des templates
find src tests -name '*.php' -exec php -l {} \;     # syntaxe PHP
```

## 5. Dépannage courant

| Symptôme | Cause probable / remède |
|---|---|
| `Bind for 0.0.0.0:3307 failed: port is already allocated` | Un `emc-mysql8` standalone occupe 3307 : le Compose utilise 3308 par défaut depuis ce correctif — mettez à jour le dépôt et relancez. Besoins spécifiques : `DB_PORT=3309 docker compose up -d`. |
| `SQLSTATE[HY000] [1045] Access denied for 'resto'` | Mot de passe `DATABASE_URL` ≠ mot de passe réel du serveur. Alignez `.env.local` (natif) ou `MYSQL_PASSWORD` (compose), ou recréez le conteneur avec les bons identifiants. |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL pas encore prêt (attendez le healthcheck) ou mauvais port : ici **3307** côté hôte, `db:3306` dans le réseau Compose. |
| Port 8080 occupé | Changez le mapping `web` (`"8081:80"`) dans `compose.yaml`. |
| `app:sync-allergens` plein d'erreurs | Open Food Facts limite les rafales (429) : la commande réessaie déjà avec backoff ; relancez-la simplement (les succès sont cachés, seuls les échecs refrappent l'API). Hors-ligne : les plats restent `UNKNOWN`, l'appli continue de fonctionner. |
| Fixtures rechargées par erreur | `fixtures:load` purge avant de charger : ne l'exécutez qu'en deliberately. L'entrypoint Docker, lui, ne charge que sur base vide. |
| `resto_test_test does not exist` | Ancien `.env.test` pointant directement sur `resto_test` : le suffixe `_test` s'ajoute dessus. Le `.env.test` livré pointe sur `resto` (→ `resto_test`), ne le changez pas. |
