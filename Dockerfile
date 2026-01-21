FROM php:8.2-fpm-alpine

RUN apk add --no-cache icu-dev libzip-dev oniguruma-dev git unzip bash \
 && docker-php-ext-configure intl \
 && docker-php-ext-install intl pdo_mysql opcache zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

RUN addgroup -g 1000 symf \
 && adduser -G symf -g "Symfony" -D -u 1000 symf \
 && chown -R symf:symf /var/www/html
USER symf
