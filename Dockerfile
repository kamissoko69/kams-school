# ==============================================================================
# Stage 1: Build Vite / Tailwind / JS assets
# ==============================================================================
FROM node:24-alpine AS frontend

WORKDIR /app

COPY src/package.json src/package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY src/vite.config.js ./
COPY src/resources ./resources
COPY src/public ./public

RUN npm run build

# ==============================================================================
# Stage 2: Base PHP-FPM 8.4 runtime (shared by local and Render)
# ==============================================================================
FROM php:8.4-fpm-bookworm AS base

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip zip curl \
    libicu-dev libzip-dev libonig-dev libxml2-dev \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
       pdo_mysql mbstring bcmath exif pcntl gd intl zip opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/conf.d/app.ini /usr/local/etc/php/conf.d/99-kamstech.ini

WORKDIR /var/www/html

# ==============================================================================
# Stage 3: Local Docker Compose target (plain PHP-FPM behind nginx service)
# ==============================================================================
FROM base AS local

EXPOSE 9000

CMD ["php-fpm"]

# ==============================================================================
# Stage 4: Production / Render target (default final stage: Nginx + PHP-FPM)
# ==============================================================================
FROM base AS production

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning \
    PORT=10000

# Install Nginx, Supervisor, and envsubst (gettext-base)
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx supervisor gettext-base \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# PHP production config (overrides dev defaults)
COPY docker/php/conf.d/production.ini /usr/local/etc/php/conf.d/99-kamstech.ini

# Ensure PHP-FPM listens on loopback and passes Docker environment variables through
RUN sed -i 's|^listen = .*|listen = 127.0.0.1:9000|' /usr/local/etc/php-fpm.d/www.conf \
    && sed -i 's|^;*clear_env = .*|clear_env = no|' /usr/local/etc/php-fpm.d/www.conf

# Nginx template + Supervisor + Entrypoint
COPY docker/nginx/render.conf.template /etc/nginx/templates/render.conf.template
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/render/entrypoint.sh /usr/local/bin/render-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/render-entrypoint.sh \
    && chmod +x /usr/local/bin/render-entrypoint.sh

# Application source code
COPY --chown=www-data:www-data src/ /var/www/html/

# Compiled Vite assets from Stage 1
COPY --from=frontend --chown=www-data:www-data /app/public/build /var/www/html/public/build

# Install production PHP dependencies & discover packages
RUN composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts \
    && rm -f bootstrap/cache/*.php \
    && mkdir -p storage/app/public storage/app/private \
        storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

EXPOSE 10000

CMD ["/usr/local/bin/render-entrypoint.sh"]
