FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources resources
COPY public public
RUN npm run build

FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        mysql-dev \
        linux-headers \
        $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql bcmath intl opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist

COPY . .
COPY --from=assets /app/public/build /var/www/html/public/build
COPY docker/php/entrypoint.sh /usr/local/bin/guardrail-entrypoint
RUN chmod +x /usr/local/bin/guardrail-entrypoint \
    && composer dump-autoload --optimize \
    && chown -R www-data:www-data storage bootstrap/cache public/build

USER www-data
ENTRYPOINT ["guardrail-entrypoint"]
CMD ["php-fpm"]
