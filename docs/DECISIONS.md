# Journal des décisions et hypothèses — Sujet 2 : Restaurant

- **2026-12-01 — Choix du sujet :** Retenue de _Sujet 2 — Gestion d'un restaurant : carte, cuisine et stocks_ car les règles de gestion de stock, recettes/préparations, marges et inventaire s'intègrent clairement dans Symfony 7.4 et MySQL 8 dans le temps imparti.

## Réponses aux « Questions à trancher »

1. **Le coût d'un plat déjà servi change-t-il si le prix d'achat d'un ingrédient évolue ?**
    - **Décision :** Non. Le coût unitaire est figé au moment où le plat est servi (`OrderItem.unitCostCents` et `StockMovement.unitCostCents`), tandis que la marge affichée sur les plats actuels utilise le coût calculé à partir des prix d'achat courants.
    - **Justification :** L'historique des ventes reflète la réalité économique passée sans réécrire les marges déjà réalisées, tout en donnant au gérant un indicateur à jour pour les plats en vente.

2. **Comment enregistrer les pertes (casse, péremption, erreur en cuisine) ?**
    - **Décision :** Via des mouvements de stock typés dédiés (`OUT_LOSS`, `OUT_EXPIRED`, `OUT_BREAKAGE`, `OUT_ERROR`) imposant un motif, une quantité et l'utilisateur déclarant, distincts des ajustements d'inventaire.
    - **Justification :** Distinguer chaque cause de perte permet d'analyser le gaspillage et les erreurs de service plutôt que de tout noyer dans l'écart d'inventaire.

3. **Un menu « entrée + plat + dessert au choix » est-il un plat comme les autres ?**
    - **Décision :** Non. Le menu est modélisé par `Menu` et `MenuComponent` (créneaux par catégorie et plats éligibles), et lors de la commande, une ligne parente `OrderItem` porte le prix de la formule tandis que des lignes enfants `OrderItem` représentent les plats choisis pour le suivi en cuisine et le calcul du coût.
    - **Justification :** Cette structure gère proprement les choix multiples par étape, le tarif fixe de la formule et l'envoi des plats vers la cuisine.

4. **Le stock d'un ingrédient peut-il devenir négatif ?**
    - **Décision :** Non en service : commander un plat indisponible ou servir sans stock suffisant est bloqué. Seule la validation d'un inventaire physique peut ramener un stock théorique surestimé vers la quantité comptée (toujours supérieure ou égale à zéro).
    - **Justification :** Interdire le stock négatif en service évite de masquer les ruptures ou erreurs de saisie et garde les alertes et suggestions de réapprovisionnement fiables.

5. **Que faire quand l'information allergène est absente ou incohérente ?**
    - **Décision :** Utiliser un statut à trois états sur le plat (`VERIFIED`, `PARTIAL`, `UNKNOWN`), afficher un avertissement visible invitant à demander confirmation à l'équipe lorsque les données sont incomplètes, et permettre au gérant de saisir ou corriger manuellement les allergènes.

## Journal — Slice 1B (2026-12-02)

- **Prix d'achat en centimes entiers par unité de base :** `Ingredient.purchasePriceCents` reste un `int` (centimes par g/ml/pièce) ; les prix des denrées bon marché (< 10 MAD/kg) sont arrondis au centime le plus proche dans les fixtures. L'erreur induite sur le coût d'une portion reste de l'ordre de quelques centimes, négligeable pour l'affichage des marges. Réévaluable en Slice 2 (centimes par kg/L) si le calcul des coûts l'exige.
- **Cycle de vie des commandes (`OrderStatus`) :** `OPEN` → `SENT_KITCHEN` → `PARTIALLY_SERVED` → `SERVED` → `PAID`, avec `CANCELLED` terminal depuis tout statut non payé. `closedAt` n'est renseigné qu'à la clôture (`PAID`, voire `CANCELLED`).
- **Migration initiale hors-ligne :** aucun serveur MySQL n'étant accessible depuis le sandbox (Docker bloqué, sockets Unix interdits), la migration `Version20261202070000` reprend verbatim le SQL produit par `doctrine:schema:create --dump-sql` sur plateforme MySQL80 (`serverVersion=8.0`). À exécuter sur un vrai MySQL 8 via `doctrine:migrations:migrate` dès que possible.
- **Fixtures et codes-barres :** un seul code-barres est revendiqué réel et vérifié sur Open Food Facts (`3017620422003`, Nutella) ; les 12 autres sont des EAN-13 valides générés (préfixe Maroc 611) et explicitement non vérifiés — la Slice 4 les classera `UNKNOWN` via le repli prévu.

## Journal — Slice 2 (2026-12-02)

- **Explosion des recettes partagée :** `RecipeExploder` unique utilisé par `StockDecrementer` et `AvailabilityChecker`, pour garantir que le décrément et le calcul de disponibilité appliquent exactement la même mathématique (unités de base, prorata des préparations au rendement du batch).
- **Verrouillage pessimiste :** les ingrédients sont verrouillés (`PESSIMISTIC_WRITE`, triés par id) avant tout contrôle/écriture dans la transaction de service, afin d'éviter les surréservations lors de services concurrents.
- **Échec de décrément :** `wrapInTransaction` annule (savepoint) puis ferme l'EntityManager ; les appelants (Slice 3) ne doivent pas réutiliser l'EM après avoir attrapé `InsufficientStockException`.
- **Tests d'intégration :** base `resto_test` dédiée (recréée + fixtures en `setUpBeforeClass`, rollback par test) ; la base `resto` de démo n'est jamais touchée par la suite (vérifié : 33 commandes, 0 mouvements après le run).

## Journal — Slice 3 (2026-12-02)

- **Rôles et hiérarchie :** `ROLE_MANAGER` hérite `ROLE_SERVER` et `ROLE_KITCHEN` ; contrôle d'accès par préfixe de route (`/service`, `/kitchen`, `/manager`) doublé de `#[IsGranted]` sur les contrôleurs. Pas de voters objet à ce stade (tout serveur gère les commandes ouvertes) — chantier identifié.
- **Sans Form/CSRF/Validator :** formulaires HTML manuels + validation explicite dans les contrôleurs, pour tenir le délai sans ajouter de dépendances. Le login n'a donc pas de jeton CSRF ni de limitation de tentatives : à durcir (Slice 5 / semaine suivante).
- **Coûts et marges en direct :** `CostCalculator` valorise les plats/menus aux prix d'achat courants (tableau de bord + snapshots à la commande) ; l'historique servi reste figé (cf. réponse Q1).
- **Disponibilité réactive :** chaque mutation de stock (service, achat, perte, inventaire) rafraîchit les plats impactés, pour que la carte et la prise de commande reflètent immédiatement les ruptures.
- **Zéro build front :** Twig + CSS maison + JS vanilla (recherche carte, auto-refresh cuisine), aucun pipeline d'assets — démo fiable sans `npm`.

## Journal — Slice 4 (2026-12-02)

- **Classification OFF mesurée, pas supposée :** produit inconnu = HTTP 404 ; `allergens_tags` vide ou absent = « non vérifié » (jamais « sans allergènes ») ; 429/503 et incidents transport = réessais (3 tentatives, `Retry-After` honoré) puis repli `error` qui conserve les dernières données connues.
- **Tri-state par couverture « emballés » :** seuls les ingrédients à code-barres comptent pour VERIFIED/PARTIAL ; un plat sans ingrédient emballé reste UNKNOWN (défaut sûr). Les allergènes du frais (poisson, lait…) restent hors périmètre, à couvrir par une table manuelle ultérieure.
- **Fair-use API :** throttle OFF constaté (~4 requêtes rapides puis 429) → pacing 400 ms + cache long (trouvé 7 j, manquant 1 j, erreur 5 min) ; `app:sync-allergens` est idempotent et rejouable (les succès en cache ne refrappent pas l'API).
- **Libellés FR :** les tags OFF (`en:milk`) sont stockés traduits en français avec repli élégant pour les tags inconnus — affichage direct, pas de mapping en template.
