# Imagen de PHP 8.4 para desarrollo local (la misma versión que se usará en producción).
FROM php:8.4-fpm

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev \
        default-mysql-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip gd bcmath opcache \
    && rm -rf /var/lib/apt/lists/*

# Límites de subida (fotos de entrega, firmas, documentos...).
COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# PHP corre con el mismo usuario que tu sesión de Linux, así los archivos que crea
# (vendor/, storage/) siguen siendo tuyos y Rastreo puede escribir sus registros.
ARG UID=1000
ARG GID=1000
RUN groupmod -o -g "${GID}" www-data && usermod -o -u "${UID}" -g "${GID}" www-data

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /var/www/html
