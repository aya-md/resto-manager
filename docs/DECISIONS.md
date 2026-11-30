# Journal des décisions

Chaque entrée indique la date, la décision, sa justification et les alternatives écartées.

---

## 2026-11-30 — Hypothèses de départ

- Un seul restaurant, une seule salle de 60 couverts, numérotée par table.
- Une seule devise : le dirham (MAD). Les prix de vente sont TTC, la TVA n'est pas gérée.
- Hors périmètre : réservations, encaissement et facturation.
- Trois rôles : serveur, cuisine, gérant. Le gérant a tous les droits.

---

## 2026-11-30 — Questions imposées par le sujet

### Q1. Le coût d'un plat déjà servi change-t-il si le prix d'achat d'un ingrédient change ?
**Non.** Au moment où une ligne de commande part en cuisine, on enregistre un instantané de son coût (`OrderItem.unitCost`), calculé avec les coûts moyens du moment. Les marges passées restent donc exactes.

Le **coût théorique actuel** d'un plat suit, lui, les nouveaux prix : c'est lui qui sert au gérant pour fixer ses prix de vente.

Le coût d'un ingrédient est un **coût moyen pondéré**, recalculé à chaque réception :
`nouveau coût = (stock × ancien coût + quantité reçue × prix d'achat) / (stock + quantité reçue)`

*Alternatives écartées :*
- Dernier prix d'achat : trop volatil.
- FIFO (lots) : plus juste, mais trop complexe pour le délai.

### Q2. Comment enregistre-t-on les pertes (casse, péremption, erreur en cuisine) ?
Par un **mouvement de stock de type `loss`**, qui porte :
- un motif obligatoire : casse, péremption ou erreur en cuisine ;
- la quantité, l'utilisateur et la date ;
- une valorisation au coût moyen.

Le tableau de bord affiche ainsi le coût des pertes. Un écart d'inventaire que personne n'explique devient un mouvement `adjustment`, pas une perte. On distingue donc les pertes déclarées des écarts constatés.

### Q3. Un menu « entrée + plat + dessert au choix » est-il un plat comme un autre ?
**Non.** C'est une entité distincte (`SetMenu`) : une offre de prix sur une sélection de plats, sans fiche technique propre.

- **À la commande** : on crée une ligne par plat choisi, rattachée au menu. Le stock est décrémenté par les fiches techniques de ces plats.
- **Marges** : le prix du menu est réparti entre les plats choisis au prorata de leurs prix à la carte. Les marges par plat restent ainsi comparables.
- **Disponibilité** : un menu est commandable s'il reste au moins un plat disponible dans chacune de ses catégories.

### Q4. Le stock d'un ingrédient peut-il devenir négatif ?
**Non.** Un stock négatif signale toujours une erreur de saisie (une réception oubliée, une perte non déclarée). On préfère bloquer et obliger à corriger :
- un plat devient indisponible dès qu'un ingrédient ne suffit plus pour une portion ;
- une perte supérieure au stock est refusée ;
- l'inventaire ramène le stock à la réalité.

*Limite assumée :* si une réception n'a pas été saisie, le plat reste indisponible jusqu'à sa saisie. C'est aussi une incitation à saisir les réceptions.

### Q5. Que fait-on quand l'information sur les allergènes est absente ou incohérente ?
**Principe de précaution.**
- **Absente** : on n'affiche jamais « sans allergène » faute d'information. Si un ingrédient n'a pas de fiche Open Food Facts ni de saisie manuelle, le plat affiche « Allergènes non renseignés, demandez au personnel ».
- **Incohérente** (par exemple Open Food Facts et la saisie manuelle ne concordent pas) : on affiche l'union des allergènes, et l'ingrédient est signalé au gérant pour vérification.

Mieux vaut un faux positif qu'un client allergique mal informé.

---

## 2026-11-30 — Choix de conception

### D1. Les préparations de base sont calculées, pas stockées
Quand un plat utilise une préparation, on décrémente ses ingrédients bruts au prorata de son rendement.

*Alternative écartée :* stocker les préparations par lots. Cela suppose des écrans de production, ce qui est hors délai.

### D2. Une unité de base par ingrédient
L'unité de base est `g`, `ml` ou `piece`. Le service `UnitConverter` convertit les unités saisies (kg, l, cl…) et refuse les conversions incompatibles.

### D3. Le stock est décrémenté à l'envoi en cuisine
Le sujet dit « chaque plat servi ». Nous interprétons « servi » comme « envoyé en cuisine », car c'est à ce moment que les ingrédients sont engagés. Si on attendait le service, deux tables pourraient commander la dernière portion.
- Annulation avant le début de la préparation : le stock est restitué par un mouvement `cancellation`.
- Annulation après : aucune restitution, les ingrédients sont déjà utilisés.

*Alternative écartée :* décrémenter au service et calculer une « réserve » pour les plats en attente. C'est plus de code et plus de risques d'erreur.

### D4. Le stock est un journal de mouvements
Toute variation passe par `StockMovement`. Le total en cache, `Ingredient.stockQuantity`, est mis à jour dans la même transaction.

### D5. Back-office avec EasyAdmin
EasyAdmin génère les écrans de gestion (liste, création, édition) à partir des entités. C'est un gain de temps important pour le niveau 1, et le temps libéré va aux règles métier.

*Alternative écartée :* `make:crud` pour chaque entité, soit beaucoup de code répétitif.

### D6. Types numériques
Les prix sont des entiers en centimes. Les quantités et les coûts par unité de base sont des flottants, arrondis à l'affichage.

### D7. `CustomerOrder` plutôt que `Order`
`ORDER` est un mot réservé en SQL.

### D8. Langues
- Code (classes, méthodes, variables) : anglais, par convention.
- Commentaires, interface, documentation et messages de commit : français.

### D9. Priorités
Niveaux 1, 2 et 3, puis le niveau 5 (Docker), qui sera livré quoi qu'il arrive, puis le niveau 4 si le temps le permet. Trois niveaux solides valent mieux que cinq bâclés. La base MySQL tourne dans Docker dès le premier jour, et la configuration Docker complète est mise en place avant le niveau 3, pour être testée tôt et non la veille de la remise.

### D10. Version de PHP cible : 8.4
Les versions actuelles de Doctrine, de Symfony UX et de PHPUnit exigent PHP 8.4 au minimum. On fixe donc `config.platform.php = 8.4.1` (PHPUnit 13.4 exige PHP ≥ 8.4.1) dans `composer.json` et l'image Docker utilisera PHP 8.4. Le poste de développement est en PHP 8.5 ; la contrainte de plateforme garantit que les dépendances installées fonctionnent aussi dans le conteneur.

*Alternative écartée :* rétrograder les dépendances pour rester en PHP 8.3 (versions plus anciennes, modifications manuelles, aucun gain).

### D11. Gestion des secrets
- Les fichiers versionnés (`.env`, `.env.dev`) ne contiennent que des valeurs factices. Les vraies valeurs sont dans `.env.local`, ignoré par Git. Le fichier `.env.example` liste les variables à renseigner.
- L'installateur Symfony avait généré un `APP_SECRET` de développement dans `.env.dev`, inclus dans le premier commit. Il a été retiré et remplacé par un nouveau secret, stocké dans `.env.local` ; l'ancien n'est plus utilisé nulle part.
- L'historique n'est pas réécrit, conformément aux règles du défi (pas de rebase ni de force-push). Le risque est faible : il s'agissait d'un secret de développement, jamais utilisé en production.
