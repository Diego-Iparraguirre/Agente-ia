# Academic demo image (Railway). Development dependencies are included on
# purpose: the seeders build their data with Faker.
FROM dunglas/frankenphp:1.14-php8.3-bookworm AS base
RUN install-php-extensions bcmath gd intl opcache pdo_mysql zip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && composer dump-autoload --optimize --no-interaction

# Tailwind also scans the framework views, so it needs vendor/.
FROM node:22-bookworm-slim AS estilos
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY --from=base /app /app
RUN npm run build

FROM base
COPY --from=estilos /app/public/build ./public/build
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-demo.ini
CMD ["sh", "docker/inicio.sh"]
