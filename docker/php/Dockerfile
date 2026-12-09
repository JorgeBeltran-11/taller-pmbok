FROM php:8.3-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libssl-dev libfcgi-bin \
    && command -v cgi-fcgi >/dev/null \
    && docker-php-ext-install zip pcntl \
    && pecl install mongodb-2.5.10 pcov apcu \
    && docker-php-ext-enable mongodb pcov apcu \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY conf.d/apcu.ini $PHP_INI_DIR/conf.d/apcu.ini
COPY www.conf /usr/local/etc/php-fpm.d/www.conf

WORKDIR /var/www/html
