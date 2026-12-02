FROM composer:2 AS composer_bin
FROM node:22-slim AS node_bin

FROM php:8.5.12-fpm

ARG WWWUSER=1000
ARG WWWGROUP=1000

ENV APPRUN_CONTAINER=1 \
    COMPOSER_HOME=/home/appuser/.composer \
    NPM_CONFIG_CACHE=/home/appuser/.npm \
    PATH="/var/www/html/vendor/bin:/var/www/html/node_modules/.bin:/home/appuser/.composer/vendor/bin:${PATH}"

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        default-mysql-client \
        git \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libsqlite3-dev \
        libwebp-dev \
        libxml2-dev \
        libzip-dev \
        procps \
        unzip \
        zip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        pcntl \
        pdo_mysql \
        zip \
    && sed -i '/^user =/d; /^group =/d' /usr/local/etc/php-fpm.d/www.conf \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/*

COPY --from=composer_bin /usr/bin/composer /usr/bin/composer
COPY --from=node_bin /usr/local/bin/node /usr/local/bin/node
COPY --from=node_bin /usr/local/lib/node_modules /usr/local/lib/node_modules

RUN ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && ln -sf /usr/local/lib/node_modules/corepack/dist/corepack.js /usr/local/bin/corepack

COPY docker/app/php.ini /usr/local/etc/php/conf.d/99-estoque.ini
COPY docker/app/www.conf /usr/local/etc/php-fpm.d/zz-estoque.conf

RUN groupadd --force -g "${WWWGROUP}" appgroup \
    && useradd -ms /bin/bash --no-user-group -g "${WWWGROUP}" -u "${WWWUSER}" appuser \
    && mkdir -p /home/appuser/.composer /home/appuser/.npm /home/appuser/.config /var/www/html \
    && chown -R "${WWWUSER}:${WWWGROUP}" /home/appuser /var/www/html

WORKDIR /var/www/html

USER appuser

EXPOSE 9000 5173

CMD ["php-fpm"]
