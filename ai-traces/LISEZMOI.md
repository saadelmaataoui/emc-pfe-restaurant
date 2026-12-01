# Traces d'usage de l'IA — PFE Challenge EMC (Sujet 2 : Restaurant)

## Outils utilisés

| Outil                              | Rôle dans le projet                                                                                                                         |
| ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| Meta AI (Muse AI)                  | Architecture initiale du domaine restaurant, proposition du modèle d'entités, stratégie de tests et squelette d'intégration Open Food Facts |
| Assistant conversationnel (Gemini) | Structuration du prompt, vérification du dépôt/environnement, rédaction des documents d'architecture et suivi de la démarche                |

## Contenu de l'archive ZIP

- `LISEZMOI.md` — ce document de synthèse
- `prompts/` — prompts envoyés et réponses reçues (dont `01-muse-execution-plan.md`)
- `conversations/` — exports chronologiques des sessions d'assistance IA

Aucune clé API, mot de passe, secret d'environnement ou donnée personnelle n'est inclus dans cette archive ni dans le dépôt Git.

## 3 enseignements

1. **Où l'IA m'a fait gagner du temps :** Structurer rapidement la liste des entités du domaine de la restauration (recettes, préparations de base, menus composés, mouvements de stock, inventaire physique) et poser un premier cadre pour les tests automatisés et la conteneurisation Docker.
2. **Où l'IA s'est trompée ou a manqué de précision :** La recommandation initiale de re-générer le projet dans un dossier temporaire et de copier par-dessus risquait d'écraser ou d'ignorer des fichiers déjà présents dans le dépôt, et l'exemple `Dockerfile` utilisait PHP 8.2 alors que l'environnement local tourne sous PHP 8.5.13.
3. **Comment je l'ai repéré :** En vérifiant l'état réel des fichiers du dépôt (`ls -la`, `composer.json`), en contrôlant la version PHP locale (`php -v`), et en soumettant chaque règle métier à des tests automatisés et vérifications concrètes avant de la valider.
