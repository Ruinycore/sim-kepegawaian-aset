FROM mcr.microsoft.com/devcontainers/php:8.3

# Ekstensi PHP yang dibutuhkan aplikasi + Node.js untuk Vite.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        nodejs npm unzip git curl default-mysql-client \
        libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
        libxml2-dev libzip-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd pdo_mysql mbstring bcmath intl zip exif pcntl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*
