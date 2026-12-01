FROM node:26.13.0-bookworm-slim AS frontend-build
WORKDIR /build/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

FROM composer:2.11.3 AS backend-dependencies
WORKDIR /var/www/backend
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY backend/ ./
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts

FROM php:8.5.13-fpm-bookworm AS php-runtime
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libsqlite3-dev libzip-dev unzip \
    && docker-php-ext-install intl pdo_mysql pdo_sqlite zip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2.11.3 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/backend
COPY --from=backend-dependencies /var/www/backend /var/www/backend
COPY --from=frontend-build /build/frontend/dist/.vite/manifest.json /var/www/backend/public/assets-manifest.json
COPY docker/php/dev-entrypoint.sh /usr/local/bin/dev-entrypoint
RUN chmod +x /usr/local/bin/dev-entrypoint \
    && mkdir -p /var/www/uploads /var/www/backend/var \
    && chown -R www-data:www-data /var/www/uploads /var/www/backend/var
EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/dev-entrypoint"]
CMD ["php-fpm", "-F"]

FROM nginx:1.30.8-alpine3.24 AS web-runtime
COPY docker/nginx/prod.conf /etc/nginx/conf.d/default.conf
COPY --from=frontend-build /build/frontend/dist/ /usr/share/nginx/html/
