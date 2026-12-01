# Modèle de données — Sujet 2 : Gestion d'un restaurant

## Conventions générales

- **Identifiants et dates :** clés primaires entières auto-incrémentées et horodatages immuables (`DateTimeImmutable`).
- **Montants financiers :** stockés en centimes entiers (`int`) afin d'éviter les erreurs d'arrondi flottant.
- **Unités et conversion :** chaque ingrédient possède une unité de base (`g`, `ml` ou `piece`), et `stockQty` est toujours exprimé dans cette unité de base. Les lignes de recette (`RecipeItem`, `PreparationItem`, `DishPreparation`) conservent l'unité saisie (`kg`, `g`, `l`, `ml`, `piece`) et sont converties vers l'unité de base uniquement au moment du calcul/décrément via un service dédié (`UnitConverter`). Toute conversion entre familles incompatibles (`g` vers `ml`, par exemple) lève une exception explicite sans deviner de densité.

## Entités et relations principales

| Entité              | Champs clés                                                                                                                                  | Relations principales                                                                                |
| ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| `Category`          | `name` (unique), `slug` (unique), `sortOrder`                                                                                                | `OneToMany` -> `Dish`                                                                                |
| `Dish`              | `name`, `slug` (unique), `description`, `priceSellCents`, `isActive`, `isAvailable`, `allergenStatus`, `allergensCache`                      | `ManyToOne` -> `Category` ; `OneToMany` -> `RecipeItem`, `DishPreparation`, `OrderItem`              |
| `Menu`              | `name`, `description`, `priceCents`, `isActive`                                                                                              | `OneToMany` -> `MenuComponent`                                                                       |
| `MenuComponent`     | `course` (`STARTER` / `MAIN` / `DESSERT`), `position`                                                                                        | `ManyToOne` -> `Menu`, `Dish`                                                                        |
| `Ingredient`        | `name` (unique), `baseUnit`, `stockQty`, `alertThreshold`, `purchasePriceCents`, `barcode` (nullable, unique), `offAllergens`, `offSyncedAt` | `ManyToOne` -> `Supplier` ; `OneToMany` -> `RecipeItem`, `StockMovement`, `InventoryLine`            |
| `Supplier`          | `name`, `contactName`, `email`, `phone`                                                                                                      | `OneToMany` -> `Ingredient`                                                                          |
| `RecipeItem`        | `quantity`, `unit`                                                                                                                           | `ManyToOne` -> `Dish`, `Ingredient`                                                                  |
| `BasePreparation`   | `name` (unique), `batchQty`, `batchUnit`, `notes`                                                                                            | `OneToMany` -> `PreparationItem`, `DishPreparation`                                                  |
| `PreparationItem`   | `quantity`, `unit`                                                                                                                           | `ManyToOne` -> `BasePreparation`, `Ingredient`                                                       |
| `DishPreparation`   | `quantity`, `unit`                                                                                                                           | `ManyToOne` -> `Dish`, `BasePreparation`                                                             |
| `StockMovement`     | `type`, `qtyBase` (signé), `unitCostCents` (nullable), `reason` (nullable), `createdAt`                                                      | `ManyToOne` -> `Ingredient`, `User` (nullable), `OrderItem` (nullable)                               |
| `RestaurantOrder`   | `number` (unique), `tableNumber`, `status`, `createdAt`, `closedAt`                                                                          | `ManyToOne` -> `User` ; `OneToMany` -> `OrderItem`                                                   |
| `OrderItem`         | `qty`, `unitPriceCents`, `unitCostCents`, `status`, `decrementedAt`                                                                          | `ManyToOne` -> `RestaurantOrder`, `Dish` (nullable), `Menu` (nullable), `OrderItem` (parent/enfants) |
| `PhysicalInventory` | `status` (`DRAFT` / `VALIDATED`), `note`, `createdAt`, `validatedAt`                                                                         | `ManyToOne` -> `User` ; `OneToMany` -> `InventoryLine`                                               |
| `InventoryLine`     | `theoreticalQty`, `countedQty`, `variance`, `unitCostCents`                                                                                  | `ManyToOne` -> `PhysicalInventory`, `Ingredient`                                                     |
| `User`              | `email` (unique), `password`, `roles`, `displayName`                                                                                         | —                                                                                                    |

## Diagramme entité-relation (Mermaid)

```mermaid
erDiagram
    CATEGORY ||--o{ DISH : contains
    DISH ||--o{ RECIPE_ITEM : "has recipe"
    INGREDIENT ||--o{ RECIPE_ITEM : "used in"
    SUPPLIER ||--o{ INGREDIENT : supplies
    BASE_PREPARATION ||--o{ PREPARATION_ITEM : composed_of
    INGREDIENT ||--o{ PREPARATION_ITEM : "used in"
    DISH ||--o{ DISH_PREPARATION : uses
    BASE_PREPARATION ||--o{ DISH_PREPARATION : "used by"
    MENU ||--o{ MENU_COMPONENT : "has slots"
    DISH ||--o{ MENU_COMPONENT : eligible_in
    RESTAURANT_ORDER ||--o{ ORDER_ITEM : contains
    DISH ||--o{ ORDER_ITEM : ordered_as
    MENU ||--o{ ORDER_ITEM : ordered_as
    ORDER_ITEM ||--o{ ORDER_ITEM : "menu choice children"
    USER ||--o{ RESTAURANT_ORDER : takes
    INGREDIENT ||--o{ STOCK_MOVEMENT : tracks
    ORDER_ITEM ||--o{ STOCK_MOVEMENT : causes
    PHYSICAL_INVENTORY ||--o{ INVENTORY_LINE : contains
    INGREDIENT ||--o{ INVENTORY_LINE : counted_as

    CATEGORY {
        int id PK
        string name UK
        string slug UK
        int sortOrder
    }
    DISH {
        int id PK
        string name
        string slug UK
        int priceSellCents
        bool isActive
        bool isAvailable
        string allergenStatus
    }
    MENU {
        int id PK
        string name
        int priceCents
        bool isActive
    }
    MENU_COMPONENT {
        int id PK
        string course
        int position
    }
    INGREDIENT {
        int id PK
        string name UK
        string baseUnit
        decimal stockQty
        decimal alertThreshold
        int purchasePriceCents
        string barcode UK
    }
    SUPPLIER {
        int id PK
        string name
        string email
        string phone
    }
    RECIPE_ITEM {
        int id PK
        decimal quantity
        string unit
    }
    BASE_PREPARATION {
        int id PK
        string name UK
        decimal batchQty
        string batchUnit
    }
    PREPARATION_ITEM {
        int id PK
        decimal quantity
        string unit
    }
    DISH_PREPARATION {
        int id PK
        decimal quantity
        string unit
    }
    STOCK_MOVEMENT {
        int id PK
        string type
        decimal qtyBase
        int unitCostCents
        datetime createdAt
    }
    RESTAURANT_ORDER {
        int id PK
        string number UK
        int tableNumber
        string status
        datetime createdAt
    }
    ORDER_ITEM {
        int id PK
        int qty
        int unitPriceCents
        int unitCostCents
        string status
        datetime decrementedAt
    }
    PHYSICAL_INVENTORY {
        int id PK
        string status
        datetime createdAt
        datetime validatedAt
    }
    INVENTORY_LINE {
        int id PK
        decimal theoreticalQty
        decimal countedQty
        decimal variance
    }
    USER {
        int id PK
        string email UK
        json roles
        string displayName
    }
```
