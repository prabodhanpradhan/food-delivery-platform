# syntax=docker/dockerfile:1
# PHP 8.6 notes:
# - pecl is removed from official images
# - mbstring is not built in by default
# - stable phpredis 6.3.0 does NOT compile on 8.6 → use 6.4.0RC3+

FROM php:8.6-fpm-bookworm

ARG UID=1000
ARG GID=1000

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_HOME=/tmp/composer

# Use latest installer (needed for redis 6.4 configure prompts on PHP 8.6)
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip curl \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions \
        mbstring \
        intl \
        pdo_mysql \
        mysqli \
        bcmath \
        zip \
        gd \
        exif \
        pcntl \
        opcache \
        redis-6.4.0RC3

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/php/entrypoint.sh /usr/local/bin/app-entrypoint

RUN chmod +x /usr/local/bin/app-entrypoint \
    && groupmod -o -g "${GID}" www-data \
    && usermod -o -u "${UID}" -g www-data www-data

WORKDIR /var/www/html

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]
