# Stage 1: Build Vite assets
FROM node:20-alpine AS node-builder

WORKDIR /app

# Copy only what Vite needs
COPY package*.json vite.config.* postcss.config.* tailwind.config.* ./
COPY resources ./resources

RUN npm ci && npm run build

# Stage 2: PHP + Apache (Runtime)
FROM php:8.4-apache

# ---- Build args ----
ARG USER=appuser
ARG UID=1000
ARG GID=1000

# ---- System setup ----
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libzip-dev zip unzip curl \
        libpng-dev libjpeg-dev libfreetype6-dev \
        default-mysql-client; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install pdo_mysql zip gd; \
    rm -rf /var/lib/apt/lists/*

# ---- Enable Apache modules ----
RUN a2enmod rewrite headers

# ---- Create non-root user ----
RUN groupadd -g ${GID} ${USER} \
 && useradd -u ${UID} -g ${GID} -m -s /bin/bash ${USER}

# ---- Apache runs as non-root ----
RUN sed -i "s/APACHE_RUN_USER=.*/APACHE_RUN_USER=${USER}/" /etc/apache2/envvars \
 && sed -i "s/APACHE_RUN_GROUP=.*/APACHE_RUN_GROUP=${USER}/" /etc/apache2/envvars

# ---- Set working directory ----
WORKDIR /var/www/html

# ---- Copy only composer files first ----
COPY composer.json composer.lock /var/www/html/

# ---- Install Composer ----
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ---- Install PHP dependencies at build time (prod only) ----
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# ---- Copy the rest of the application code ----
COPY . /var/www/html

RUN rm -f public/hot

# ---- Copy built assets ----
COPY --from=node-builder /app/public/build ./public/build

# ---- Secure file permissions ----
RUN set -eux; \
    chmod -R 755 /var/www/html; \
    find /var/www/html -type f -exec chmod 644 {} \; ; \
    chown -R ${USER}:${USER} storage bootstrap/cache; \
    chmod -R 775 storage bootstrap/cache

# ---- Create writable directories ----
RUN mkdir -p \
    /var/www/html/storage/logs \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/bootstrap/cache \
    /run \
    /run/lock \
    /run/apache2 \
 && chown -R ${USER}:${USER} \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache \
    /run \
    /run/lock \
    /run/apache2

RUN chmod 700 /run /run/lock /run/apache2

# ---- Disable Apache PID file (required for non-root + read-only containers) ----
RUN sed -i 's|^PidFile .*|PidFile /tmp/apache2.pid|' /etc/apache2/apache2.conf

# ---- Disable PHP execution in uploads, storage, and cache ----
RUN printf '%s\n' \
    '<Directory "/var/www/html/public/uploads">' \
    '    php_flag engine off' \
    '    Options -ExecCGI -Indexes' \
    '</Directory>' \
    '<Directory "/var/www/html/storage">' \
    '    php_flag engine off' \
    '    Options -ExecCGI -Indexes' \
    '</Directory>' \
    '<Directory "/var/www/html/bootstrap/cache">' \
    '    php_flag engine off' \
    '    Options -ExecCGI -Indexes' \
    '</Directory>' \
    > /etc/apache2/conf-available/disable-php-writable.conf \
 && a2enconf disable-php-writable

# ---- Apache document root ----
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/*.conf

# ---- Switch to non-root user ----
USER ${USER}

CMD ["apache2-foreground"]
