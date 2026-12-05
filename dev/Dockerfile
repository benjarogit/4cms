ARG PHP_BASE=php:8.5.13-apache-bookworm@sha256:d957bad3ee176f590dd7585c24cbd995e1635d203225d82d0cace11422793e34
FROM ${PHP_BASE}

RUN sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources \
    && apt-get update \
    && apt-get install -y --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j2 exif gd mysqli zip \
    && apt-get clean \
    && find /var/lib/apt/lists -mindepth 1 -delete

RUN install -d -o www-data -g www-data -m 0700 /var/www/fourcms-database-backups

COPY php.ini /usr/local/etc/php/conf.d/zz-fourcms-dev.ini
COPY apache.conf /etc/apache2/conf-enabled/fourcms-dev.conf
