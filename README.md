# Resto Souss — Gestion d'un restaurant : carte, cuisine et stocks

**EMC PFE Challenge · Sujet 2** — Application web complète : carte et menus composés,
prise de commande en salle, écran cuisine, stocks et inventaires, marges,
allergènes (Open Food Facts). Deadline : 2 décembre 2026, 22h00 (heure du Maroc).

> Installation : voir [INSTALL.md](INSTALL.md) (Docker recommandé : `docker compose up`).

## Stack

| Couche | Choix |
|---|---|
| Langage / framework | PHP 8.5 · Symfony 7.4 |
| Base de données | MySQL 8 (hôte **3308** en Compose via `DB_PORT`, **3307** en standalone natif ; conteneur 3306) |
| ORM / migrations | Doctrine ORM 3 · MigrationsBundle · FixturesBundle |
| Front | Twig + CSS maison + JS vanilla (aucun build, aucun `npm`) |
| Tests | PHPUnit 13 (27 tests, 108 assertions) |
| API externe | Open Food Facts (recherche par code-barres) |
| Conteneurs | PHP 8.5-FPM + Nginx + MySQL 8 (`compose.yaml`) |

## Architecture du domaine

**Entités** (`src/Entity/`, 16) : `Category`, `Dish`, `Menu`, `MenuComponent`
(créneau entrée/plat/dessert + plat éligible), `Ingredient`, `Supplier`,
`RecipeItem`, `BasePreparation`, `PreparationItem`, `DishPreparation`,
`RestaurantOrder`, `OrderItem` (parent = formule, enfants = plats choisis),
`StockMovement` (livre des mouvements), `PhysicalInventory`, `InventoryLine`,
`User`. Modèle détaillé + diagramme Mermaid : [docs/MODELE.md](docs/MODELE.md).

**Règles de gestion appliquées partout :**

- **Argent en centimes entiers** (`int`) : prix de vente, coûts, valorisations —
  jamais de flottants. Les snapshots (`OrderItem`, `StockMovement`) figent
  l'histoire ; les coûts courants se recalculent aux prix d'achat du jour.
- **Stocks en unités de base** (`g`, `ml`, `piece`) ; les lignes de recette
  gardent leur unité de saisie (`kg`, `g`, `l`, `ml`, `piece`) et sont converties
  au calcul via `UnitConverter`. Conversion inter-familles interdite (exception).
- **Décrément atomique** : servir un plat (`StockDecrementer`) explose la recette
  + préparations (prorata au rendement du batch), verrouille les ingrédients
  (`PESSIMISTIC_WRITE`), contrôle tout avant d'écrire quoi que ce soit, journalise
  un mouvement `OUT_SERVICE` par ingrédient. Idempotent (`decrementedAt`) ;
  stock insuffisant → `InsufficientStockException`, rien n'est persisté.
- **Disponibilité réactive** (`AvailabilityChecker`) : portions max = ingrédient
  limitant ; chaque mutation de stock rafraîchit les plats impactés ; commande
  d'un plat indisponible refusée avec message explicite.
- **Inventaire physique** : snapshot théorique → comptages → validation atomique
  (écarts, mouvements `ADJUSTMENT_±`, stock := compté, inventaire figé).
- **Pertes typées** : `OUT_LOSS`, `OUT_EXPIRED`, `OUT_BREAKAGE`, `OUT_ERROR` avec
  motif obligatoire — jamais d'ajustement silencieux.
- **RBAC** : `ROLE_SERVER` (salle), `ROLE_KITCHEN` (cuisine), `ROLE_MANAGER`
  (gérant, hérite des deux autres). Contrôle par préfixe de route + `#[IsGranted]`.
- **Allergènes OFF à 3 états** : `VERIFIED` (tous les ingrédients emballés résolus),
  `PARTIAL`, `UNKNOWN` (défaut sûr). Client HTTP caché avec réessais (429/503),
  commande `app:sync-allergens`, libellés français.

Réponses justifiées aux 5 « Questions à trancher » + journal : [docs/DECISIONS.md](docs/DECISIONS.md).

## Fonctionnalités par écran

| Écran | Route | Rôle | Contenu |
|---|---|---|---|
| Carte publique | `/menu` | — | plats par catégorie, dispo, allergènes, formules, recherche |
| Service | `/service` | SERVER | commandes : création (plats + formules à choix), envoi cuisine, encaissement, annulation |
| Cuisine | `/kitchen` | KITCHEN | KDS 3 colonnes (à faire / en préparation / servis), auto-refresh, décrément au service |
| Gérant | `/manager` | MANAGER | marges par plat, top ventes, réappro, pertes valorisées, stocks, achats, pertes, inventaires, plats, menus |

Comptes démo : `manager@resto.ma`, `cuisine@resto.ma`, `serveur@resto.ma`
(mot de passe dans [INSTALL.md](INSTALL.md)).

## Tranches livrées (slices)

1A — Énumérations + 8 entités cœur · 1B — 7 entités restantes, 2 migrations,
fixtures (3 fournisseurs, 56 ingrédients, 5 préparations, 23 plats, 2 menus,
4 utilisateurs, 33 commandes) · 2 — moteur de stock (`UnitConverter`,
`RecipeExploder`, `StockDecrementer`, `AvailabilityChecker`) + tests ·
3 — sécurité/RBAC + UI complète + smoke HTTP · 4 — Open Food Facts
(client caché + réessais, sync, tri-state, tests) · 5 — conteneurisation,
documentation, traces IA.

Détail d'exécution par tranche : [ai-traces/prompts/](ai-traces/prompts/).

## Limites connues (honnêtement)

- Pas de jeton CSRF ni de limitation de tentatives sur le login (paquets
  `security-csrf` / `rate-limiter` non installés, faute de temps).
- Pas de voters objet : tout serveur gère toutes les commandes ouvertes.
- Pas de surcharge manuelle des allergènes par plat (prévu par la décision Q5,
  non implémenté) ; allergènes du frais hors périmètre du tri-state.
- Pas de test automatisé de course concurrente réelle (verrou pessimiste
  structurel, relu mais non prouvé par test parallèle).
- `AvailabilityChecker` couvert indirectement (pas de classe de test dédiée).
- Le build Docker n'a pas pu être exécuté dans le sandbox agent (Docker
  inaccessible) : `Dockerfile`/`compose.yaml` suivent les recettes officielles
  mais doivent être validés par `docker compose up` sur une machine hôte.
