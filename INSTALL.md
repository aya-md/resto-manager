# Installation

## Prérequis

- **Docker** avec Docker Compose v2 : Docker Desktop (macOS, Windows) ou Docker Engine (Linux).
- **Git**.
- Ports libres sur la machine : **8085** (application) et **3307** (MySQL). Voir « Dépannage » pour en changer.

Rien d'autre n'est nécessaire : PHP, Composer, Nginx et MySQL tournent dans les conteneurs.

## Installation et lancement

```bash
git clone https://github.com/aya-md/resto-manager.git
cd resto-manager
docker compose up --build
```

Au premier lancement, Docker :
1. construit l'image de l'application (PHP 8.4, extensions, dépendances Composer) ;
2. démarre MySQL 8.4 et crée la base de développement et la base de test ;
3. applique les migrations Doctrine ;
4. charge les données de démonstration (environ une minute) : 4 fournisseurs, 51 ingrédients, 5 préparations de base, 20 plats, 2 menus et 14 jours d'historique.

L'application est prête quand le journal affiche :

```
Application prête : http://localhost:8085/admin
```

Les lancements suivants sont rapides : les données sont conservées et ne sont pas rechargées.

## Accès

| Écran | Adresse |
|---|---|
| Connexion | http://localhost:8085/login |
| Salle : plan des tables et prise de commande (serveur) | http://localhost:8085/salle |
| Cuisine : plats à préparer et pertes (cuisine) | http://localhost:8085/cuisine |
| Tableau de bord : marges, ventes, réapprovisionnement (gérant) | http://localhost:8085/tableau-de-bord |
| Inventaires (gérant) | http://localhost:8085/inventaires |
| Back-office : carte, fiches techniques, stock, achats (gérant) | http://localhost:8085/admin |

Après connexion, chaque rôle arrive directement sur son écran.

## Comptes de démonstration

Mot de passe commun : **`demo1234`** (comptes de démonstration, pas des secrets).

| Rôle | E-mail |
|---|---|
| Gérant | `gerant@resto.test` |
| Serveur | `serveur1@resto.test` |
| Serveur | `serveur2@resto.test` |
| Cuisine | `cuisine@resto.test` |

## Situations de démonstration

- **Plats indisponibles** : les feuilles de brick sont épuisées (lot périmé), donc les briouates et la pastilla ne peuvent pas être commandées.
- **Réapprovisionnement** : la menthe fraîche et les citrons confits sont sous leur seuil d'alerte.
- **Service en cours** : tables 3 et 8 envoyées en cuisine, table 12 en cours de saisie.
- **Inventaire** : un inventaire validé il y a deux jours, avec un écart de 8 % sur les oignons.

## Commandes utiles

```bash
# Lancer les tests automatisés (base de test séparée)
docker compose exec php vendor/bin/phpunit

# Recharger les données de démonstration
docker compose exec php php -d memory_limit=512M bin/console doctrine:fixtures:load --no-interaction --no-debug

# Tout arrêter
docker compose down

# Tout supprimer, données comprises (le prochain lancement repart de zéro)
docker compose down -v
```

## Dépannage

| Problème | Solution |
|---|---|
| `port is already allocated` ou `address already in use` | Un port est déjà utilisé. Choisissez-en d'autres : `APP_HTTP_PORT=8090 MYSQL_HOST_PORT=3310 docker compose up --build`. |
| `502 Bad Gateway` dans le navigateur | L'application démarre encore (chargement des données). Attendez le message « Application prête » dans `docker compose logs -f php`. |
| Le conteneur `php` s'arrête au démarrage | Lisez son journal : `docker compose logs php`. En cas de base incohérente, repartez de zéro avec `docker compose down -v` puis `docker compose up --build`. |
| Les modifications du code ne sont pas prises en compte | Le code est copié dans l'image : reconstruisez-la avec `docker compose up --build`. |
| Première construction très lente | Normal : Docker télécharge les images et les dépendances. Les suivantes réutilisent le cache. |

## Développement sans Docker pour l'application (optionnel)

Avec PHP 8.4+, Composer et la CLI Symfony installés, seule la base tourne dans Docker :

```bash
docker compose up -d database
cp .env.example .env.local          # puis renseigner APP_SECRET et DATABASE_URL
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php -d memory_limit=512M bin/console doctrine:fixtures:load --no-interaction --no-debug
symfony server:start -d --no-tls    # http://127.0.0.1:8000/admin
```
