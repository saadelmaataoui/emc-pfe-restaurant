# Traces d'usage de l'IA — PFE Challenge EMC (Sujet 2 : Restaurant)

## Outils utilisés

| Outil                              | Rôle dans le projet                                                                                                                         |
| ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| Meta AI (Muse AI)                  | Architecture initiale du domaine restaurant, proposition du modèle d'entités, stratégie de tests et squelette d'intégration Open Food Facts |
| Assistant conversationnel (Gemini) | Structuration du prompt, vérification du dépôt/environnement, rédaction des documents d'architecture et suivi de la démarche                |
| Agent de code headless (tranches)  | Implémentation Slices 1A→5 : entités, migrations, fixtures, services métier, tests PHPUnit, UI/RBAC, intégration OFF, packaging Docker     |

## Contenu de l'archive ZIP

- `LISEZMOI.md` — ce document de synthèse
- `prompts/` — prompts envoyés et réponses reçues par tranche :
  `01-muse-execution-plan.md`, `03-slice-1a-entities.md`,
  `04-slice-1b-entities-migrations-fixtures.md`, `05-slice-2-stock-engine.md`,
  `06-slice-3-security-and-ui.md`, `07-slice-4-openfoodfacts.md`,
  `08-slice-5-packaging-and-docs.md` (pas de `02` : numérotation des tranches)
- `conversations/` — exports chronologiques des sessions d'assistance IA
  (à compléter par le candidat selon ses outils)

## Secrets et données personnelles

Aucune clé d'API, aucun secret de production, aucune donnée personnelle ne
figure dans cette archive ni dans le dépôt versionné (vérifié par recherche
le 2026-12-02 : aucune clé privée, aucun token, aucun e-mail personnel —
`pfe@educationmedia.ma` cité dans la démarche est un contact public du sujet).
Sont volontairement présents car exigés par le livrable : les identifiants de
**démo locale uniquement** (comptes `*@resto.ma` / `demo1234`, base MySQL
`resto`/`restosecret`), les contacts fournisseurs **fictifs** des fixtures, et
les chemins de machines anonymisés (`~` au lieu du répertoire personnel).

## 3 enseignements

1. **Où l'IA m'a fait gagner du temps :** Structurer rapidement la liste des entités du domaine de la restauration (recettes, préparations de base, menus composés, mouvements de stock, inventaire physique) et poser un premier cadre pour les tests automatisés et la conteneurisation Docker.
2. **Où l'IA s'est trompée ou a manqué de précision :** La recommandation initiale de re-générer le projet dans un dossier temporaire et de copier par-dessus risquait d'écraser ou d'ignorer des fichiers déjà présents dans le dépôt, et l'exemple `Dockerfile` utilisait PHP 8.2 alors que l'environnement local tourne sous PHP 8.5.13.
3. **Comment je l'ai repéré :** En vérifiant l'état réel des fichiers du dépôt (`ls -la`, `composer.json`), en contrôlant la version PHP locale (`php -v`), et en soumettant chaque règle métier à des tests automatisés et vérifications concrètes avant de la valider.

## Compléments issus des tranches agent (relire et adopter si pertinent)

1. **Où l'agent a fait gagner du temps :** générer d'un bloc entités, fixtures
   réalistes (56 ingrédients, 23 plats) et contrôleurs/Twig des 4 espaces, puis
   prouver chaque tranche contre le vrai MySQL 8 via un tunnel (27 tests verts,
   smoke HTTP 18/18) — sans cela, chaque slice aurait coûté une demi-journée.
2. **Où l'agent s'est trompé :** hypothèses fausses sur `wrapInTransaction`
   (rollback total supposé, en réalité savepoint + fermeture de l'EM), sur le
   chargement des configs de test (`config/packages/test/` écrasé par
   `services.yaml`), et sur l'API OFF (404 et throttle 429 découverts en
   frappant vraiment l'API, pas en la lisant).
3. **Comment cela a été repéré :** en exécutant systématiquement plutôt qu'en
   relisant (PHPUnit, smoke HTTP réel, sync OFF réelle), et en traitant chaque
   rouge comme une exigence — jamais en assouplissant le test ou le code pour
   obtenir un vert.
