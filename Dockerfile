# syntax=docker/dockerfile:1

# ---- PHP com as extensões usadas por todos os estágios ----
FROM php:8.5-fpm-alpine AS base
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql redis pcntl intl
WORKDIR /var/www/html

# ---- Desenvolvimento: o código entra por bind mount ----
FROM base AS dev
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# ---- Dependências PHP de produção ----
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative

# ---- Build do frontend ----
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
ARG VITE_APP_NAME=DelayApp
RUN npm run build

# ---- Aplicação ----
FROM base AS app
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/production.ini $PHP_INI_DIR/conf.d/zz-production.ini
COPY docker/php/fpm.conf /usr/local/etc/php-fpm.d/zz-pool.conf
COPY --chmod=755 docker/php/entrypoint.sh /usr/local/bin/entrypoint
COPY --from=vendor --chown=www-data:www-data /var/www/html ./
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
USER www-data
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ---- Servidor web: entrega os estáticos sem passar pelo PHP ----
FROM nginx:1.29-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
COPY --from=assets /app/public/build /var/www/html/public/build
