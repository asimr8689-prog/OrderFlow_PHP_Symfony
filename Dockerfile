# OrderFlow - PHP 8.4 (falls back to 8.3-compatible syntax) + Symfony runtime image
FROM php:8.4-cli-bookworm AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev libpq-dev libonig-dev \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql intl zip opcache pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/orderflow

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction || true

COPY . .
RUN composer dump-autoload --optimize --no-dev || true

ENV APP_ENV=prod
EXPOSE 8000

CMD ["php", "-d", "variables_order=EGPCS", "-S", "0.0.0.0:8000", "-t", "public"]
