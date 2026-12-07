FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libssl-dev \
    && docker-php-ext-install zip pcntl \
    && pecl install mongodb pcov \
    && docker-php-ext-enable mongodb pcov \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
