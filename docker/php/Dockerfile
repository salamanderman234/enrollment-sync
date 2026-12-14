FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev \
        libicu-dev \
        unzip \
        git \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN echo "memory_limit=128M" > /usr/local/etc/php/conf.d/memory-limit.ini

WORKDIR /app
