#!/bin/sh
# Démarrage du conteneur PHP : prépare la base, charge la démo au premier lancement, puis lance PHP-FPM.
set -e

if [ "$1" = 'php-fpm' ]; then
    # Secret propre à ce conteneur, généré au premier démarrage : jamais dans le dépôt (D11).
    if [ ! -f .env.local ]; then
        echo "APP_SECRET=$(head -c 16 /dev/urandom | od -An -tx1 | tr -d ' \n')" > .env.local
    fi

    echo "Migrations de la base de développement et de la base de test…"
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=test

    if php bin/console app:database:is-empty; then
        echo "Base vide : chargement des données de démonstration (environ une minute)…"
        php -d memory_limit=512M bin/console doctrine:fixtures:load --no-interaction --no-debug
    fi

    echo "Application prête : http://localhost:${APP_HTTP_PORT:-8085}/admin"
fi

# Script d'origine de l'image PHP officielle.
exec docker-php-entrypoint "$@"
