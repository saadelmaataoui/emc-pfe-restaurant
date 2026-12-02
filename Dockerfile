FROM php:8.5-fpm-bookworm

WORKDIR /srv/app

# System deps for compiling extensions.
RUN apt-get update && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip git

# PHP extensions, installed SEQUENTIALLY on purpose: the previous
# `docker-php-ext-install -j"$(nproc)" ...` parallel build raced and failed with
# `cp: cannot stat 'modules/*'`. opcache is already built into the PHP 8.5 base
# image (no install/enable step needed — `docker-php-ext-enable opcache` fails
# with `error: 'opcache' does not exist`).
# (mbstring intentionally omitted: symfony/polyfill-mbstring covers it.)
RUN docker-php-ext-install pdo_mysql
RUN docker-php-ext-install intl
RUN docker-php-ext-install zip

RUN rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# Dependencies first (better layer caching). Dev deps included on purpose:
# fixtures + faker ARE the demo dataset loaded by the entrypoint.
COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-interaction --prefer-dist

COPY . .
RUN composer dump-autoload --optimize \
    && mkdir -p var/cache var/log \
    && chown -R www-data:www-data var

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
