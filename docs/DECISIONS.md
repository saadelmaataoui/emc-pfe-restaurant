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
