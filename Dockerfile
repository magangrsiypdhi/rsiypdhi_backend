# Stage 1: Build frontend assets with Node.js and pnpm
FROM node:22-bookworm-slim AS frontend

WORKDIR /app

RUN npm install -g pnpm

COPY package.json pnpm-lock.yaml pnpm-workspace.yaml .npmrc ./
RUN pnpm install --frozen-lockfile

COPY vite.config.js tsconfig.json ./
COPY resources/ ./resources/
COPY public/ ./public/

RUN pnpm run build

# Stage 2: PHP 8.4 + Apache + Microsoft SQL Server drivers
FROM php:8.4-apache-bookworm

ENV DEBIAN_FRONTEND=noninteractive
ENV ACCEPT_EULA=Y

# System dependencies + Microsoft ODBC Driver 18
RUN apt-get update && apt-get install -y \
    ca-certificates \
    curl \
    gnupg \
    git \
    unzip \
    zip \
    libicu-dev \
    libzip-dev \
    libonig-dev \
    unixodbc \
    unixodbc-dev \
    $PHPIZE_DEPS \
    && curl -fsSL \
        https://packages.microsoft.com/config/debian/12/packages-microsoft-prod.deb \
        -o packages-microsoft-prod.deb \
    && dpkg -i packages-microsoft-prod.deb \
    && rm packages-microsoft-prod.deb \
    && apt-get update \
    && apt-get install -y msodbcsql18 \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions
RUN docker-php-ext-install -j"$(nproc)" \
    bcmath \
    exif \
    intl \
    opcache \
    pcntl \
    zip

# Install PIE (PHP Installer for Extensions)
RUN curl -fL \
    https://github.com/php/pie/releases/latest/download/pie.phar \
    -o /usr/local/bin/pie \
    && chmod +x /usr/local/bin/pie

# Install Microsoft SQL Server PHP drivers
RUN pie install microsoft/sqlsrv \
    && pie install microsoft/pdo_sqlsrv \
    && php --ri sqlsrv \
    && php --ri pdo_sqlsrv

# Apache configuration
RUN a2enmod rewrite headers

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri \
    -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/000-default.conf \
    && sed -ri \
    's/AllowOverride None/AllowOverride All/g' \
    /etc/apache2/apache2.conf

# Listen on port 8080
RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' \
    /etc/apache2/sites-available/000-default.conf

EXPOSE 8080

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy Laravel project and built frontend assets
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Install PHP dependencies
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && composer install \
        --no-dev \
        --prefer-dist \
        --optimize-autoloader \
        --no-interaction

# Entrypoint script
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Laravel permissions
RUN chown -R www-data:www-data \
    storage \
    bootstrap/cache

# Production defaults
ENV APP_ENV=production
ENV APP_DEBUG=false

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://localhost:8080/up || exit 1

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
