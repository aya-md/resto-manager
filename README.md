# Gestion de restaurant — Défi PFE EMC

**Sujet n° 2 : gestion de restaurant (carte, cuisine et stock).**
Réalisé par Aya Mahmoud, étudiante en génie logiciel à l'ENSA Agadir.

Stack : Symfony 7.4 · PHP 8.4 · MySQL 8.4 · Doctrine ORM et migrations · Twig, Stimulus et Turbo · EasyAdmin 5 · Docker.

## Niveaux réalisés

| Niveau | Contenu | État |
|---|---|---|
| 1 | Carte, fiches techniques (avec préparations de base), ingrédients, fournisseurs, achats, pertes, inventaire | ✅ |
| 2 | Commandes, décrément du stock à l'envoi en cuisine, disponibilité des plats, menus, annulation | ✅ |
| 3 | Comptes et rôles, écran de salle, écran cuisine, tableau de bord du gérant | ✅ |
| 5 | Installation complète avec Docker, testée sur une machine propre | ✅ |
| 4 | Allergènes via Open Food Facts | ❌ non réalisé |

Le niveau 4 n'a pas été fait : j'ai choisi de terminer et de tester solidement les niveaux 1, 2, 3 et 5 plutôt que de les livrer à moitié (D9). La règle prévue pour des allergènes absents ou incohérents reste documentée (Q5).

## Ce que fait l'application

- **Serveur** (`/salle`) : plan des 15 tables, ouverture d'une table, ajout de plats et de menus, envoi en cuisine, service, annulation, clôture. Un plat qu'on ne peut pas préparer avec le stock actuel est affiché « Indisponible ».
- **Cuisine** (`/cuisine`) : plats à préparer, en préparation et prêts, rafraîchis automatiquement ; déclaration des pertes (casse, péremption, erreur).
- **Gérant** :
  - **tableau de bord** (`/tableau-de-bord`) : chiffre d'affaires, marge théorique et marge réalisée par plat, meilleures ventes, coût des pertes, suggestions de réapprovisionnement par fournisseur ;
  - **inventaires** (`/inventaires`) : comptage, écarts, ajustement du stock ;
  - **back-office** (`/admin`) : carte, menus, préparations, fiches techniques, ingrédients, fournisseurs, achats (réception), mouvements de stock, commandes, comptes.

Règles principales :
- le stock est décrémenté à l'envoi en cuisine, y compris les ingrédients des préparations de base ;
- il ne devient jamais négatif, même si deux commandes partent en même temps (verrou) ;
- le coût d'un plat est figé à l'envoi, et le coût des ingrédients suit le coût moyen pondéré des achats.

## Lancer le projet

```bash
git clone https://github.com/aya-md/resto-manager.git
cd resto-manager
docker compose up --build
```

Puis ouvrir http://localhost:8085/login. Mot de passe de démonstration : `demo1234`.
Comptes : `gerant@resto.test`, `serveur1@resto.test`, `cuisine@resto.test`.

Tout le détail (prérequis, adresses, situations de démonstration, dépannage) : **[INSTALL.md](INSTALL.md)**.

## Tests

```bash
docker compose exec php vendor/bin/phpunit
```

115 tests :
- **unitaires** : entités, règles et calculs ;
- **d'intégration** : services avec une vraie base MySQL de test, remise à zéro entre chaque test ;
- **fonctionnels** : écrans et contrôle d'accès.

Les règles de calcul ont été écrites test d'abord : l'historique Git montre le commit du test en échec avant celui du code.

| Règle | Référence | Test(s) |
|---|---|---|
| Conversion d'unités, refus des unités incompatibles | D2 | `UnitConverterTest` |
| Le stock ne devient jamais négatif | Q4 | `IngredientTest::testStockCanNeverBecomeNegative`, `PurchaseAndLossTest::testALossLargerThanTheStockIsRefusedAndChangesNothing` |
| Les erreurs d'arrondi ne bloquent pas une consommation exacte | R12 | `IngredientTest::testFloatRoundingErrorsDoNotBlockAnExactConsumption` |
| Règles des fiches techniques (unités, doublons, lignes obligatoires) | R2, R11 | `RecipeRulesTest` |
| Préparations développées en ingrédients bruts, quantités cumulées | D1 | `RecipeCalculatorTest::testDevelopsPreparationsIntoRawIngredients`, `testAddsUpTheSameIngredientFromDifferentPaths` |
| Coût inconnu tant qu'un ingrédient n'a jamais été acheté | R1 | `RecipeCalculatorTest::testTheCostIsUnknownWhenAnIngredientHasNoPriceYet` |
| Coût moyen pondéré à la réception d'un achat | R5 | `AverageCostCalculatorTest`, `PurchaseAndLossTest::testASecondPurchaseUpdatesTheWeightedAverageCost` |
| Un achat reçu ne peut être ni modifié ni reçu deux fois | R5 | `StockTest::testAReceivedPurchaseCannotBeChanged`, `PurchaseAndLossTest::testAPurchaseCannotBeReceivedTwice` |
| Une perte exige un motif et est valorisée au coût moyen | Q2 | `StockTest::testALossRequiresAReason`, `PurchaseAndLossTest::testALossDecreasesTheStockAndIsValuedAtTheAverageCost` |
| Un plat n'est disponible que si tous ses ingrédients sont en stock | R3 | `RecipeCalculatorTest::testADishIsAvailableOnlyIfEveryIngredientIsInStock`, `OrderServiceTest::testADishThatCannotBeMadeIsRefusedWhenAdded`, `FloorScreenTest::testAnUnavailableDishCannotBeAdded` |
| Décrément à l'envoi, y compris via les préparations, tracé par ligne | D3 | `OrderServiceTest::testSendingToTheKitchenDecrementsEveryIngredientIncludingThroughPreparations`, `testEachConsumptionIsTracedToItsOrderItem` |
| Envoi refusé en bloc si le besoin cumulé dépasse le stock | R17 | `OrderServiceTest::testSendingIsRefusedAsAWholeWhenTheCombinedNeedExceedsTheStock` |
| Coût figé à l'envoi en cuisine | Q1 | `OrderTest::testSendingFreezesTheCostAndTheTime` |
| Cycle de vie d'un plat commandé (pas de retour en arrière) | R16 | `OrderTest` (6 tests de transitions) |
| L'annulation restitue le stock seulement si la cuisine n'a pas commencé | R18 | `OrderServiceTest::testCancellingADishSentToTheKitchenPutsTheStockBack`, `testCancellingADishAlreadyInPreparationDoesNotPutTheStockBack` |
| Une seule commande ouverte par table ; clôture quand tout est servi ou annulé | R4 | `OrderServiceTest::testATableCannotHaveTwoOpenOrders`, `OrderTest::testAnOrderCannotBeClosedWhileADishIsStillInTheKitchen` |
| Menu : un plat par catégorie, prix réparti au prorata | Q3 | `SetMenuPriceSplitterTest`, `OrderServiceTest::testASetMenuSplitsItsPriceBetweenTheChosenDishes`, `testASetMenuNeedsExactlyOneDishPerCategory` |
| Inventaire : écart, seuil de 5 %, refus si le stock a bougé | R6 | `StockTest::testAVarianceAboveFivePercentIsSignificant`, `InventoryServiceTest`, `InventoryScreenTest` |
| Réapprovisionnement : remonter à deux fois le seuil, par fournisseur | R5 | `RestockSuggesterTest` |
| Chaque rôle n'accède qu'à ses écrans | R7, R22 | `AccessControlTest`, et un test d'accès refusé dans chaque test d'écran |

## Principaux choix

Tous les choix sont datés et justifiés dans le [journal des décisions](docs/DECISIONS.md). Les plus importants :
- **Le stock est un journal de mouvements immuables** (achat, consommation, perte, ajustement) : chaque quantité est traçable (D4, R15).
- **Le coût d'un plat servi ne change plus** quand le prix d'achat change : il est figé à l'envoi en cuisine. C'est ce qui permet de comparer la marge théorique et la marge réalisée (Q1, R24).
- **Les préparations de base sont calculées, pas stockées** : la sauce tomate n'a pas de stock propre, ses ingrédients sont décrémentés (D1).
- **Double vérification du stock avec verrou** à l'envoi en cuisine, pour que deux serveurs ne puissent pas consommer le même stock (R17).
- **Les règles vivent dans les entités et les services**, jamais dans les écrans : les contrôleurs ne font qu'appeler les services (R11, R23).

## Limites connues

- Niveau 4 (allergènes) non réalisé.
- La réception d'un achat dans le back-office passe par un lien (requête GET) : c'est une limite d'EasyAdmin, documentée en R20.
- Les comptes sont créés par les données de démonstration ; pas encore de création de compte depuis le back-office.
- L'écran cuisine se rafraîchit toutes les 5 secondes au lieu d'être en temps réel (Mercure écarté, R7).
- Pas d'intégration continue (GitHub Actions) : prévue dans le backlog.

## Sécurité

- **Aucun secret dans le dépôt** : `.env` ne contient que des valeurs d'exemple, les vrais secrets sont dans `.env.local` (ignoré par Git). Chaque installation Docker génère son propre `APP_SECRET`.
- **Une fuite connue et traitée** : `symfony new` avait écrit un `APP_SECRET` de développement dans `.env.dev` au premier commit. Il a été retiré et remplacé ; il n'a jamais servi en dehors de mon poste. L'historique est conservé tel quel, car le réécrire aurait demandé un push forcé (D11, R25).
- **Vérification** : tout l'historique a été scanné avec gitleaks. La seule fuite trouvée est celle-ci, enregistrée dans `.gitleaksignore`.
- Formulaires protégés par des jetons CSRF ; accès contrôlé par rôle sur chaque écran.

## Données masquées

Conformément à la consigne, les traces ont été nettoyées avant l'envoi : l'ancien
`APP_SECRET` de développement (déjà remplacé, cf. D11 dans `docs/DECISIONS.md`) et
mon adresse e-mail personnelle sont masqués (« [masqué] »). Aucun autre contenu n'a été modifié.

## Utilisation de l'IA

J'ai travaillé avec un assistant IA (Claude) comme binôme de développement. Chaque commit contenant du code produit avec l'IA commence par **`[AI]`** ; les autres sont de moi. Les traces (journal, sessions, leçons) sont livrées à part, dans l'archive des traces IA.

## Documentation

- [Installation et utilisation](INSTALL.md)
- [Modèle de données](docs/MODELE.md)
- [Journal des décisions](docs/DECISIONS.md)
