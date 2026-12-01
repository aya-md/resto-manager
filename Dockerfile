# syntax=docker/dockerfile:1
# Niveau 5 : une seule commande (docker compose up) installe et lance l'application (DECISIONS.md, R21).

# --- Étape 1 : application Symfony servie par PHP-FPM ---
FROM php:8.4-fpm-alpine AS php_app

# Extensions PHP nécessaires : MySQL (pdo_mysql), formats français (intl), cache d'opcodes, archives Composer.
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl opcache zip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY docker/php/zz-app.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY --chmod=755 docker/php/entrypoint.sh /usr/local/bin/app-entrypoint

# APP_ENV n'est pas fixé ici : le fichier .env donne « dev », et PHPUnit peut passer en « test ».
ENV COMPOSER_HOME=/tmp/composer

WORKDIR /app
RUN chown www-data:www-data /app
# Tout tourne sous l'utilisateur www-data : pas de fichiers de cache appartenant à root.
USER www-data

# Dépendances d'abord : cette couche reste en cache tant que composer.lock ne change pas.
COPY --chown=www-data:www-data composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader --no-progress

COPY --chown=www-data:www-data . .
# Secret factice limité à la construction (vidage du cache) ; le vrai est généré au démarrage.
RUN composer dump-autoload --no-interaction \
    && APP_SECRET=build-only composer run-script --no-interaction post-install-cmd

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]

# --- Étape 2 : serveur web Nginx, avec les fichiers publics de l'application ---
FROM nginx:1.27-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=php_app /app/public /app/public
