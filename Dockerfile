FROM composer:2.9.5 AS composer

FROM php:8.4-cli-bookworm

ARG UID=1000
ARG GID=1000

LABEL org.opencontainers.image.title="Static Data Object package development" \
      org.opencontainers.image.description="PHP 8.4 development image with Composer and pcov." \
      org.opencontainers.image.source="https://github.com/xfudox/laravel-static-data-object"

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && groupadd --gid "${GID}" app \
    && useradd --uid "${UID}" --gid "${GID}" --create-home --shell /bin/bash app

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /app

USER app
