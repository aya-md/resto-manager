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

---

## 2026-11-30 — Révisions issues de la séance « grill-me »

Avant d'écrire le moindre code, une séance de questions-réponses avec l'IA a passé en revue chaque partie de la conception. Les décisions ci-dessous précisent ou révisent les entrées précédentes. Les entrées précédentes ne sont pas réécrites, pour garder la trace de l'évolution.

### R1. Ingrédients et fournisseurs
- Un seul fournisseur par défaut, facultatif, par ingrédient.
- La suppression d'un ingrédient utilisé (fiche technique, mouvements) est refusée par la clé étrangère, avec un message clair. L'archivage est reporté au backlog.
- Le nom d'un ingrédient est unique.
- **Révision de Q1 : coût initial.** `unitCost` reste vide tant qu'aucun achat n'a été réceptionné, et le stock n'augmente que par un achat réceptionné. Tout stock a donc un coût réel, par construction. Un plat dont un ingrédient n'a pas encore de prix affiche « Marge non calculable ». Si le stock est nul ou le coût vide au moment d'une réception, le nouveau coût est égal au prix d'achat.
  *Alternative écartée :* un coût estimé saisi à la création. Ce serait un chiffre inventé qui fausserait toutes les marges.

### R2. Fiches techniques
- Une ligne qui utilise une préparation doit avoir une unité de même nature que son rendement (volume, masse ou pièce).
- Aucune conversion masse ↔ volume, faute de densité. Unités acceptées : kg, g, l, cl, ml, pièce. Les fractions de pièce sont autorisées (0,5 citron).
- La disponibilité et le coût additionnent les besoins **par ingrédient**, qu'ils soient directs ou issus d'une préparation. Un même ingrédient ne peut pas figurer deux fois en direct dans un plat.
- Un plat a au moins une ligne de fiche technique.
- Modifier une fiche technique n'affecte pas les commandes déjà envoyées (stock déjà décrémenté, coût figé). Pas de versionnage des fiches.

### R3. Plats et menus
- Catégories fixes (énumération) : entrée, plat, dessert, boisson.
- Le changement de saison passe par l'indicateur `active`. Une entité « Saison » est reportée au backlog.
- Un prix de vente inférieur au coût est autorisé (choix commercial possible), mais signalé en rouge sur le tableau de bord.
- Menu : le client choisit exactement un plat par catégorie présente dans le menu. Les plats inactifs ou indisponibles ne sont pas proposés.
- Répartition du prix du menu au prorata des prix à la carte. Le dernier plat reçoit le reliquat, pour que la somme soit égale au prix du menu au centime près.

### R4. Commandes (précise D3)
- Une seule commande par table, ouverte pendant tout le repas. Une table ne peut pas avoir deux commandes ouvertes.
- Statuts d'une ligne : `draft` (panier du serveur) → `pending` (envoyée en cuisine) → `in_progress` → `ready` → `served`, plus `cancelled`. Statuts d'une commande : `open`, `closed`.
- Le stock est décrémenté au passage `draft` → `pending`.
- Transitions autorisées :
  - cuisine : `pending` → `in_progress` → `ready` ;
  - serveur : `ready` → `served` ;
  - annulation d'une ligne `pending` par le serveur : le stock est restitué ;
  - annulation d'une ligne `in_progress` par la cuisine ou le gérant : pas de restitution ;
  - aucun retour en arrière.
- La disponibilité est revérifiée au moment de l'envoi, dans une transaction. S'il manque un plat, l'envoi est refusé en bloc, avec un message qui nomme le plat.
- Concurrence : verrou pessimiste (`PESSIMISTIC_WRITE`) sur les ingrédients concernés, toujours pris dans le même ordre (par identifiant) pour éviter les interblocages. Cette partie est limitée à 30 minutes de travail ; au-delà, le risque est documenté et le verrou passe au backlog.
- Une ligne porte une quantité. Les plats d'un menu ont une quantité de 1.
- Une commande ne peut être clôturée que si toutes ses lignes sont servies ou annulées. Pas d'encaissement.

### R5. Achats
- Pas de réception partielle : le gérant corrige les quantités réellement livrées, puis valide. Un achat réceptionné n'est plus modifiable ; toute correction passe par une perte ou un inventaire.
- Le prix est saisi par unité d'achat (85 DH le kg), puis converti en coût par unité de base (0,085 DH le g).
- Suggestions de réapprovisionnement : si le stock est inférieur ou égal au seuil, proposer de remonter à deux fois le seuil, regroupé par fournisseur. Une version fondée sur la consommation réelle est reportée au backlog.
- Seul le gérant gère les achats.

### R6. Pertes et inventaire
- Les pertes sont saisies par la cuisine ou le gérant : ingrédient, quantité avec son unité, motif, commentaire facultatif.
- Le stock théorique d'un inventaire est un instantané pris au démarrage. La validation est refusée si un mouvement de stock a eu lieu depuis sur un ingrédient compté.
- L'inventaire liste tous les ingrédients. Une ligne vide signifie « non compté » et ne crée aucun ajustement.
- L'écart est affiché en unité de base, en dirhams et en pourcentage. Les écarts supérieurs à 5 % sont mis en évidence, avec un total valorisé.
- Un excédent sur un ingrédient jamais acheté est refusé (cohérent avec R1).
- Les ajustements sont valorisés au coût moyen et ne le modifient pas : seuls les achats modifient le coût moyen.

### R7. Utilisateurs et rôles
- `ROLE_MANAGER` inclut `ROLE_WAITER` et `ROLE_KITCHEN` (hiérarchie des rôles de Symfony).

| | Serveur | Cuisine | Gérant |
|---|---|---|---|
| Prise de commande (prendre, envoyer, servir, annuler `pending`) | ✅ | | ✅ |
| Écran cuisine (`pending` → `in_progress` → `ready`, annuler `in_progress`) | | ✅ | ✅ |
| Saisir une perte | | ✅ | ✅ |
| Back-office (carte, fiches techniques, ingrédients, fournisseurs) | | | ✅ |
| Achats, inventaire, tableau de bord | | | ✅ |

- Les comptes sont créés par les données de démonstration. La création de comptes depuis le back-office sera ajoutée à la fin du niveau 3 si le temps le permet.
- Connexion par formulaire (e-mail et mot de passe). Après connexion, chaque rôle arrive sur son écran : prise de commande, écran cuisine ou tableau de bord.
- Tout serveur peut servir toute table. Le serveur qui ouvre la commande est enregistré.
- L'écran cuisine se rafraîchit toutes les 5 secondes avec Turbo.
  *Alternative écartée :* Mercure (temps réel). Il demande un service Docker supplémentaire et met le niveau 5 en risque.

### R8. Données de démonstration
- Restaurant marocain-méditerranéen à Agadir : 20 plats, 5 préparations de base (sauce tomate, pâte à pizza, pâte brisée, fond de volaille, chermoula), une cinquantaine d'ingrédients, 4 fournisseurs, 2 menus.
- Comptes de démonstration : 1 gérant, 2 serveurs, 1 cuisinier. Le mot de passe de démonstration est indiqué dans INSTALL.md : ce sont des identifiants de démonstration exigés par le sujet, pas des secrets.
- Un historique d'environ 14 jours (achats réceptionnés, commandes servies, pertes, un inventaire validé) est généré **via nos propres services**, pour que stock, mouvements et coûts soient cohérents par construction. Les dates passées sont gérées par le composant Clock de Symfony.
- Situations de démonstration prévues : un ingrédient sous son seuil (suggestion de réapprovisionnement) et un ingrédient en rupture (plat indisponible).
- `doctrine-fixtures-bundle`, données écrites à la main, sans Faker (des noms de plats aléatoires seraient absurdes).

### R9. Tests
- Base de test séparée (`resto_test`), remise à zéro entre chaque test par `dama/doctrine-test-bundle` (chaque test s'exécute dans une transaction annulée).
- Tests unitaires : conversion d'unités, coût moyen pondéré, répartition du prix des menus, écart d'inventaire, suggestion de réapprovisionnement.
- Tests d'intégration : décrément du stock à l'envoi (y compris via les préparations), indisponibilité d'un plat, refus d'envoi en cas de stock insuffisant, restitution ou non à l'annulation, refus d'une perte supérieure au stock, validation de l'inventaire et son refus si le stock a bougé.
- Tests fonctionnels : contrôle d'accès par rôle.
- Chaque test est écrit avec son service, jamais tout à la fin. Les tests de la conversion d'unités et du coût moyen sont écrits avant le code.
- Objectif : chaque règle du niveau 2 est couverte par au moins un test. Le README indique quel test couvre quelle règle.
- Intégration continue (GitHub Actions) : après Docker, si le temps le permet.

### Backlog (si le temps le permet)
- Archivage des ingrédients au lieu du refus de suppression.
- Entité « Saison » pour préparer la carte suivante à l'avance.
- Suggestions de réapprovisionnement fondées sur la consommation réelle.
- Consultation des fiches techniques en lecture seule par la cuisine.
- Mercure pour un écran cuisine en temps réel.
- Intégration continue avec GitHub Actions.
- Niveau 4 (allergènes via Open Food Facts).

---

## 2026-11-30 — Décisions prises pendant le codage

### R10. Suppression d'un fournisseur
Un ingrédient perd simplement son fournisseur par défaut (`ON DELETE SET NULL`). Le fournisseur par défaut est facultatif, et il ne sert qu'aux suggestions de réapprovisionnement. Un fournisseur qui a des achats restera protégé par la relation `Purchase`, ajoutée plus tard.

### R11. Où vivent les règles des fiches techniques
Les règles R2 sont écrites dans les entités (`getRuleViolations()`) et dans la classe `App\Validator\RecipeRules`, qui regroupe les règles communes aux plats et aux préparations. Le validateur de Symfony se contente de rapporter ces erreurs (`#[Assert\Callback]`).
*Pourquoi :* les tests restent de vrais tests unitaires, sans base de données. Passer par le validateur complet aurait exigé une base, à cause de la contrainte `UniqueEntity`.

### R12. Erreurs d'arrondi sur le stock
Un stock compris entre −0,000001 et +0,000001 est ramené à zéro. Une sortie n'est refusée que si elle rend le stock inférieur à −0,000001. Sans cette tolérance, consommer 0,3 après avoir reçu 0,1 puis 0,2 échouerait ou laisserait un stock résiduel de 0,0000000000000000555.

### R13. Prix d'un plat figé à l'ajout au panier
Le prix d'une ligne de commande est figé quand le serveur ajoute le plat au panier, et non à l'envoi en cuisine. Un prix qui changerait entre les deux surprendrait le serveur et le client. Le **coût**, lui, reste figé à l'envoi (Q1), car c'est à ce moment que le stock est consommé.

### R14. Entités construites avec leurs données obligatoires
Une commande, une ligne de commande, un achat, un inventaire et un mouvement de stock reçoivent leurs données obligatoires (table, serveur, fournisseur, date…) dans leur constructeur. Un objet incomplet ne peut donc pas exister. La date est toujours fournie par l'appelant, via l'horloge de Symfony (`ClockInterface`), pour dater les données de démonstration et figer l'heure dans les tests (R8).
*Conséquence :* pour créer un achat depuis le back-office, le contrôleur EasyAdmin devra construire l'objet lui-même (méthode `createEntity`).

### R15. Mouvements de stock immuables
Un mouvement de stock n'a aucun setter : une erreur se corrige par un nouveau mouvement, jamais en modifiant l'historique. Son constructeur vérifie la cohérence du signe (un achat entre du stock, une consommation ou une perte en sort) et impose un motif pour une perte, et seulement pour une perte (Q2).

### R16. Cycle de vie dans les énumérations
Les transitions autorisées d'une ligne de commande sont décrites dans l'énumération `OrderItemStatus` (`allowedNext()`), et l'entité refuse toute autre transition. Passer en « envoyé » n'est possible que par `markSent()`, qui fige le coût.
*Alternative écartée :* le composant Workflow de Symfony, plus puissant mais configuré en YAML, disproportionné pour six statuts.

---

## 2026-12-01 — Envoi en cuisine et annulation

### R17. Double vérification du stock à l'envoi
L'envoi en cuisine vérifie le stock deux fois :
1. **avant la transaction**, pour afficher un message clair au serveur (après un échec dans une transaction, Doctrine ferme l'EntityManager et l'écran ne pourrait plus rien afficher) ;
2. **dans la transaction**, après avoir relu chaque ingrédient avec un verrou (`refresh` en `PESSIMISTIC_WRITE`, soit un `SELECT … FOR UPDATE`). C'est cette seconde vérification qui fait foi : un autre envoi sur les mêmes ingrédients attend la fin de la transaction.

Les ingrédients sont verrouillés dans un ordre fixe (par identifiant) pour éviter les interblocages. Les besoins de tout le panier sont additionnés avant la vérification : deux plats d'un même envoi peuvent se disputer le même ingrédient. Le verrou a été mis en place dans la limite de temps fixée en R4.

### R18. L'annulation restitue exactement ce qui a été consommé
Annuler un plat envoyé mais pas encore en préparation crée, pour chaque mouvement de consommation de cette ligne, un mouvement de restitution de même quantité et de même coût. On ne recalcule pas à partir de la fiche technique, qui a pu changer entre-temps (R2).

### R19. Données de démonstration
- Générées par `doctrine:fixtures:load` en appelant nos propres services : réception des achats, commandes, envoi en cuisine, pertes, inventaire. L'horloge globale de Symfony (`Clock::set`) est avancée pas à pas pour dater chaque action sur les 14 derniers jours.
- L'historique est « aléatoire » mais reproductible : le générateur est initialisé avec une graine fixe (`mt_srand(2026)`). Les plats sont tirés selon une popularité, pour que le tableau de bord ait des meilleures ventes nettes.
- Le réassort de J-7 se fait à des prix 10 % plus élevés, ce qui fait varier le coût moyen pondéré.
- Situations de démonstration : feuilles de brick périmées (briouates et pastilla indisponibles), menthe et citrons confits sous leur seuil (suggestions de réassort), un inventaire validé avec un écart supérieur à 5 % (oignons), et un service en cours aujourd'hui (tables 3, 8 et 12).
- Comptes : `gerant@resto.test`, `serveur1@resto.test`, `serveur2@resto.test`, `cuisine@resto.test`, mot de passe de démonstration `demo1234`.

### R20. Back-office avec EasyAdmin 5
- Écrans de gestion pour la carte (plats et fiches techniques, menus, préparations), les ingrédients, les fournisseurs et les achats. Les lignes de fiche technique et d'achat se saisissent directement dans le formulaire du plat ou de l'achat.
- Le stock et le coût moyen d'un ingrédient sont affichés mais jamais modifiables à la main (D4, R1). L'unité de base n'est plus modifiable après la création.
- Mouvements de stock, commandes et comptes sont en lecture seule : les mouvements sont immuables (R15), les commandes se prennent sur l'écran de salle et la création de comptes est au backlog (R7).
- Un achat se crée en brouillon, se corrige, puis se réceptionne par l'action « Réceptionner ». Une fois réceptionné, il ne peut plus être modifié ni supprimé (R5). Pour que le formulaire de création fonctionne, le fournisseur d'un achat peut être vide en PHP le temps de la saisie ; la validation et la base l'exigent.
- *Limite connue :* les actions personnalisées d'EasyAdmin sont des liens (requête GET), sans jeton CSRF. Le risque est faible, car le back-office est réservé au gérant connecté, mais une version finale utiliserait un formulaire POST protégé.

---

## 2026-12-01 — Livraison (niveau 5)

### R21. Architecture Docker
- **Trois services** : `database` (MySQL 8.4), `php` (Symfony sur PHP-FPM 8.4) et `web` (Nginx). C'est la séparation demandée par le sujet, et Nginx sert directement les fichiers publics.
- **Une seule image, deux étapes** (*multi-stage build*) : l'étape `php_app` installe les extensions et les dépendances ; l'étape `web` reprend seulement le dossier `public/` de la première. Les deux conteneurs ont ainsi exactement les mêmes fichiers publics.
- **Démarrage automatique** : à chaque lancement, le conteneur `php` applique les migrations (base de développement et base de test). Il ne charge les données de démonstration que si la base ne contient encore aucun compte (commande `app:database:is-empty`) : un redémarrage ne réécrase pas les données.
- **Environnement `dev`** : les données de démonstration et le profileur reposent sur des dépendances de développement. Une mise en production utiliserait l'environnement `prod` et des données réelles.
- **Pas de secret dans le dépôt** : `APP_SECRET` est généré au premier démarrage du conteneur dans son `.env.local`, exclu de l'image et du dépôt. Les mots de passe MySQL de `compose.yaml` sont des valeurs par défaut d'une base locale jetable, modifiables par variables d'environnement.
- **Port 8085 par défaut** plutôt que 8080, souvent déjà occupé sur un poste de développeur (constaté sur le nôtre). Modifiable par `APP_HTTP_PORT`.
- **Pièges évités** : PHP-FPM efface par défaut les variables d'environnement (`clear_env = no` les transmet à Symfony) ; le contrôle de santé de MySQL passe par TCP, car pendant son initialisation MySQL n'écoute pas encore le réseau ; tout tourne sous l'utilisateur `www-data`, pour qu'aucun fichier de cache n'appartienne à `root`. `APP_ENV` n'est pas fixé dans l'image : une variable d'environnement réelle l'emporterait sur la configuration de PHPUnit et les tests démarreraient en `dev` (erreur constatée puis corrigée).
- Le chargement des données de démonstration se fait sans le mode debug (`--no-debug`), qui garde chaque requête SQL en mémoire.
- **Test sur installation vierge (01/12/2026)** : clone neuf du dépôt, volumes vides, autres ports. Migrations des deux bases, chargement automatique des données de démonstration, back-office accessible et 91 tests au vert dans le conteneur.

---

## 2026-12-01 — Niveau 3 : comptes et rôles

### R22. Connexion et contrôle d'accès
- Connexion par formulaire (`form_login` de Symfony) avec protection CSRF. La vérification du mot de passe est faite par le pare-feu, pas par notre code.
- Les droits sont déclarés en un seul endroit, `access_control` dans `security.yaml`, par préfixe d'URL : `/admin` pour le gérant, `/cuisine` pour la cuisine, `/salle` pour les serveurs, et tout le reste exige d'être connecté. Le gérant hérite des deux autres rôles (`role_hierarchy`).
- Après connexion, la page d'accueil redirige chaque rôle vers son écran.
- Des tests fonctionnels vérifient les règles par de vraies requêtes HTTP : visiteur anonyme renvoyé vers la connexion, serveur refusé sur le back-office (403), cuisine refusée en salle (403), gérant autorisé partout, et page d'arrivée de chaque rôle.

### R23. Écrans de cuisine et de salle
- **Cuisine (`/cuisine`)** : un tableau en trois colonnes (en attente, en préparation, prêt). Chaque plat avance d'un clic, par une requête POST protégée par un jeton CSRF propre à la ligne. Le tableau est un *Turbo Frame* rechargé toutes les quelques secondes par un contrôleur Stimulus, sans recharger la page, et jamais pendant une requête en cours. La déclaration de perte est accessible depuis cet écran.
- **Salle (`/salle`)** : le plan des 15 tables montre les tables libres et occupées. Sur une table, le serveur ouvre la commande, ajoute des plats ou des menus (prix figé au panier, R13), envoie en cuisine, marque les plats servis, annule une ligne et clôture la table.
- **Toutes les actions passent par les services** (`OrderService`) : les règles (double vérification du stock avec verrou, R17 ; annulation qui reverse la consommation, R18) restent au même endroit, et les écrans ne font qu'afficher.
- **Après chaque action** : redirection 303 (Post/Redirect/Get), pour qu'un rafraîchissement ne renvoie pas la commande deux fois. Un plat indisponible ou une transition refusée s'affiche en message, jamais en page d'erreur.
- **Jeton CSRF par table** (`floor-table-N`) pour les actions de salle.

### R24. Tableau de bord du gérant
- **Période** : les 14 derniers jours, ce qui correspond à l'historique des données de démonstration.
- **Indicateurs** : chiffre d'affaires servi, marge réalisée et coût des pertes déclarées (Q2).
- **Marge par plat**, deux valeurs : la marge **théorique** (prix moins coût d'une portion au coût moyen actuel), qui sert à fixer les prix, et la marge **réalisée** sur les plats servis, calculée avec le coût figé à l'envoi en cuisine (Q1). Les plats sont triés de la marge la plus faible à la plus forte ; une marge négative est en rouge (R3) ; un plat dont un ingrédient n'a pas encore de prix affiche « Non calculable » (R1).
- **Meilleures ventes** : les 5 plats les plus servis, avec leur chiffre d'affaires.
- **Réapprovisionnement** : les ingrédients au seuil ou en dessous, avec la quantité pour remonter à deux fois le seuil, regroupés par fournisseur (R5). La règle est couverte par des tests unitaires.
- Le gérant arrive sur ce tableau de bord après connexion ; le back-office reste accessible depuis le menu.

### R25. Contrôle des secrets dans l'historique (2 décembre 2026)
- **Scan** de tout l'historique avec gitleaks (61 commits) : **une seule fuite**, l'ancien `APP_SECRET` de développement que `symfony new` avait écrit dans `.env.dev` au premier commit (cf. D11).
- **Impact limité** : cette clé ne servait qu'en développement local, pour signer les jetons CSRF et les sessions. Elle n'a jamais été utilisée dans un déploiement ; elle a été retirée et remplacée (vérifié : absente du code actuel et de `.env.local`). Chaque installation Docker génère son propre secret.
- **Historique conservé tel quel** : le réécrire exigerait un push forcé, contraire à la règle du projet, et ne servirait à rien puisque le dépôt est public. La bonne pratique est de remplacer le secret, ce qui est fait.
- **`.gitleaksignore`** enregistre cette fuite connue : un nouveau scan ne doit plus rien trouver. Commande : `docker run --rm -v "$PWD:/repo" ghcr.io/gitleaks/gitleaks:latest git /repo --redact`.

### R26. Écran d'inventaire (2 décembre 2026)
- **Constat** : la logique de l'inventaire (R6) était écrite et testée, mais aucun écran ne permettait au gérant de l'utiliser. Corrigé avant la livraison.
- **Écran Symfony + Twig** plutôt qu'EasyAdmin : compter une cinquantaine d'ingrédients est un seul long formulaire, qu'EasyAdmin gère mal. Accessible depuis la barre du haut et le menu du back-office (`/inventaires`, gérant uniquement).
- **Déroulé** : démarrer (stock attendu figé), saisir les quantités comptées (enregistrables en plusieurs fois), valider. Un seul inventaire en cours à la fois.
- **Toutes les règles restent dans `InventoryService`** : lignes vides non comptées, refus si le stock a bougé pendant le comptage, refus d'un excédent sur un ingrédient sans coût. L'écran affiche le refus en message.
- **Tests fonctionnels** : validation avec ajustement du stock, refus après une perte pendant le comptage, accès refusé au serveur.
