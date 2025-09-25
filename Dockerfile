FROM composer:2 AS vendor
WORKDIR /app

COPY composer.json composer.lock* symfony.lock* ./

RUN composer self-update --2 \
 && composer config --global allow-plugins.symfony/flex true \
 && composer config --global allow-plugins.symfony/runtime true \
 && composer clear-cache \
 && composer install --no-interaction --prefer-dist --no-scripts


FROM php:8.2-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libzip-dev libicu-dev zlib1g-dev libonig-dev \
 && docker-php-ext-install intl opcache zip \
 && pecl install redis && docker-php-ext-enable redis \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/symfony-app

COPY --from=vendor /app/vendor ./vendor
COPY composer.json composer.lock* symfony.lock* ./
COPY . .

RUN echo "opcache.enable=0" > /usr/local/etc/php/conf.d/99-dev-opcache.ini

RUN composer dump-autoload -o \
 && composer run-script auto-scripts || true

CMD ["php-fpm"]
