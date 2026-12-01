# Modèle de données

## Diagramme

```mermaid
erDiagram
    SUPPLIER ||--o{ INGREDIENT : "fournisseur par défaut"
    SUPPLIER ||--o{ PURCHASE : "reçoit"
    PURCHASE ||--|{ PURCHASE_LINE : "contient"
    INGREDIENT ||--o{ PURCHASE_LINE : "acheté dans"
    INGREDIENT ||--o{ STOCK_MOVEMENT : "historique"
    PREPARATION ||--|{ PREPARATION_LINE : "composée de"
    INGREDIENT ||--o{ PREPARATION_LINE : "utilisé dans"
    DISH ||--|{ DISH_LINE : "fiche technique"
    INGREDIENT |o--o{ DISH_LINE : "ingrédient brut"
    PREPARATION |o--o{ DISH_LINE : "ou préparation de base"
    SET_MENU }o--o{ DISH : "propose"
    USER ||--o{ CUSTOMER_ORDER : "prend"
    CUSTOMER_ORDER ||--|{ ORDER_ITEM : "contient"
    DISH ||--o{ ORDER_ITEM : "commandé comme"
    SET_MENU |o--o{ ORDER_ITEM : "dans le cadre de"
    ORDER_ITEM |o--o{ STOCK_MOVEMENT : "provoque"
    INVENTORY ||--|{ INVENTORY_LINE : "compte"
    INGREDIENT ||--o{ INVENTORY_LINE : "compté dans"
    USER ||--o{ STOCK_MOVEMENT : "saisit"
    USER ||--o{ INVENTORY : "réalise"

    SUPPLIER {
        string name
        string email
        string phone
    }
    INGREDIENT {
        string name
        enum baseUnit "g | ml | piece"
        float stockQuantity "toujours en unité de base"
        float alertThreshold "seuil de réapprovisionnement"
        float unitCost "coût moyen pondéré, vide avant le 1er achat"
    }
    PREPARATION {
        string name "sauce, pâte, fond"
        float yieldQuantity "rendement d'une recette"
        enum yieldUnit
    }
    PREPARATION_LINE {
        float quantity
        enum unit "kg, g, l, cl, ml, piece"
    }
    DISH {
        string name
        enum category "starter | main | dessert | drink"
        int priceCents "prix de vente TTC en centimes"
        bool active "présent sur la carte de saison"
    }
    DISH_LINE {
        float quantity "pour une portion"
        enum unit "kg, g, l, cl, ml, piece"
    }
    SET_MENU {
        string name
        int priceCents
        bool active
    }
    USER {
        string email
        string fullName "nom affiché"
        json roles "ROLE_WAITER | ROLE_KITCHEN | ROLE_MANAGER"
        string password "haché"
    }
    CUSTOMER_ORDER {
        int tableNumber
        enum status "open | closed"
        datetime createdAt
    }
    ORDER_ITEM {
        int quantity
        enum status "draft | pending | in_progress | ready | served | cancelled"
        int unitPriceCents "instantané du prix"
        float unitCost "instantané du coût"
    }
    STOCK_MOVEMENT {
        enum type "purchase | consumption | loss | adjustment | cancellation"
        float quantity "signée, en unité de base"
        float unitCost
        enum lossReason "casse | péremption | erreur cuisine (pertes uniquement)"
        string comment "facultatif"
        datetime createdAt
    }
    PURCHASE {
        enum status "draft | received"
        datetime createdAt
        datetime receivedAt
    }
    PURCHASE_LINE {
        float quantity
        enum unit
        int unitPriceCents "prix par unité saisie"
    }
    INVENTORY {
        enum status "draft | validated"
        datetime startedAt "instantané du stock théorique"
        datetime validatedAt
    }
    INVENTORY_LINE {
        float theoreticalQty "stock attendu"
        float countedQty "stock compté"
    }
```

## Vue d'ensemble

Le modèle est découpé en quatre blocs, qui correspondent aux quatre besoins du gérant.

| Bloc | Entités | Rôle |
|---|---|---|
| Carte | `Dish`, `SetMenu` | Ce que le client peut commander, et à quel prix |
| Recettes | `DishLine`, `Preparation`, `PreparationLine` | Ce qu'il faut pour produire une portion |
| Stock et achats | `Ingredient`, `Supplier`, `Purchase`, `PurchaseLine`, `StockMovement`, `Inventory`, `InventoryLine` | Ce qu'on a, ce qu'on achète, ce qu'on perd |
| Salle et cuisine | `User`, `CustomerOrder`, `OrderItem` | Qui commande quoi, et où en est chaque plat |

Les noms de classes sont en anglais (convention PHP/Symfony). Toute l'interface est en français.

## Choix expliqués

### 1. Unités : une unité de base par ingrédient
Chaque ingrédient a une seule unité de base : `g`, `ml` ou `piece`. Son stock est toujours stocké dans cette unité. Les lignes de recette et d'achat gardent l'unité saisie (kg, cl…) pour rester lisibles. Le service `UnitConverter` convertit vers l'unité de base et refuse les unités incompatibles (par exemple des kg pour un ingrédient en ml). Ce service est couvert par des tests unitaires.

### 2. Le stock est un journal de mouvements
Toute variation de stock crée un `StockMovement` : achat reçu, consommation, perte, ajustement d'inventaire ou annulation. `Ingredient.stockQuantity` est un total en cache, mis à jour dans la même transaction que le mouvement. On garde ainsi la traçabilité (qui, quand, pourquoi) sans recalculer la somme à chaque affichage.

### 3. Préparations de base : calculées, pas stockées
Une préparation (sauce, pâte, fond) a un rendement, par exemple « 2 l de sauce tomate ». Quand un plat utilise 0,1 l de sauce, on décrémente les ingrédients bruts de la sauce au prorata (0,1 / 2 = 5 % de la recette). Une préparation ne contient que des ingrédients bruts, sur un seul niveau. Cela suffit pour le besoin et évite de gérer une production par lots.

### 4. Une ligne de fiche technique pointe vers un ingrédient OU une préparation
`DishLine` a deux relations optionnelles, `ingredient` et `preparation`. Une contrainte de validation impose qu'exactement l'une des deux soit renseignée. On évite ainsi l'héritage Doctrine, qui serait plus complexe pour un gain nul ici.

### 5. Disponibilité d'un plat
Un plat est disponible si, pour chaque ingrédient brut nécessaire (directement ou via une préparation), le stock couvre au moins une portion. La disponibilité est calculée à la demande, pas stockée, pour ne jamais être désynchronisée du stock.

### 6. Instantanés sur la ligne de commande
`OrderItem` enregistre le prix de vente et le coût au moment de l'envoi en cuisine. Les marges réalisées restent justes même si la carte ou les prix d'achat changent ensuite (voir DECISIONS.md, Q1).

### 7. Le menu n'est pas un plat
`SetMenu` est une offre de prix sur une sélection de plats, sans fiche technique propre (voir DECISIONS.md, Q3).

### 8. Types numériques
- Prix de vente et prix d'achat : entiers en centimes de dirham (`priceCents`), donc exacts.
- Quantités et coût par unité de base : nombres flottants, arrondis uniquement à l'affichage. Le coût d'un gramme de sel (0,0005 DH) ne tient pas en centimes entiers. Une petite imprécision est acceptable pour une estimation de coût.

### 9. `CustomerOrder` plutôt que `Order`
`ORDER` est un mot réservé en SQL. Une table `order` casse les requêtes MySQL, d'où le nom `CustomerOrder` (table `customer_order`).

### 10. Cycle de vie d'une ligne de commande

```mermaid
stateDiagram-v2
    [*] --> draft : ajout au panier (serveur)
    draft --> pending : envoi en cuisine, stock décrémenté
    pending --> in_progress : la cuisine commence
    in_progress --> ready : la cuisine termine
    ready --> served : le serveur sert
    pending --> cancelled : annulation (stock restitué)
    in_progress --> cancelled : annulation (stock non restitué)
    served --> [*]
    cancelled --> [*]
```

Une commande reste `open` pendant tout le repas et passe à `closed` quand toutes ses lignes sont servies ou annulées. Voir DECISIONS.md, R4.

## Évolutions prévues
- **Niveau 4 (allergènes)** : ajout sur `Ingredient` d'un code-barres, d'une liste d'allergènes (JSON) et de la source de l'information (Open Food Facts ou saisie manuelle), via une migration dédiée.
