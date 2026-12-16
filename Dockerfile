# Build with --pull so that the base images carry the latest security fixes:
#   docker build --pull -t <image>:<tag> .

# ---- Stage 1: Vite assets ----
FROM node:24-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts

COPY vite.config.js postcss.config.js tailwind.config.js ./
COPY resources ./resources
RUN npm run build

# ---- Stage 2: PHP dependencies (Composer stays out of the final image) ----
# Same PHP version as the runtime stage, so that Composer checks the right platform
FROM php:8.4-cli-alpine AS vendor

RUN apk add --no-cache unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# gd and zip are missing in this stage only; the runtime stage installs them
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --ignore-platform-req=ext-gd \
    --ignore-platform-req=ext-zip

COPY app ./app
COPY database ./database
RUN composer dump-autoload --no-dev --no-scripts --optimize

# ---- Stage 3: PHP + Apache runtime ----
FROM php:8.4-apache

ARG USER=appuser
ARG UID=1000
ARG GID=1000

# Extensions. Afterwards everything needed only to build them is purged, compilers
# included, keeping the shared libraries that PHP links to.
RUN set -eux; \
    runtimePackages="$(apt-mark showmanual)"; \
    apt-get update; \
    apt-get upgrade -y; \
    apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        libfreetype6-dev \
        libjpeg-dev \
        libpng-dev \
        libzip-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" gd pdo_mysql zip; \
    apt-mark auto '.*' > /dev/null; \
    apt-mark manual $runtimePackages > /dev/null; \
    apt-mark auto $PHPIZE_DEPS > /dev/null; \
    { find /usr/local -type f -executable; echo /usr/lib/apache2/modules/libphp.so; } \
        | xargs -r ldd 2>/dev/null \
        | awk '/=>/ { so = $(NF-1); if (index(so, "/usr/local/") == 1) next; gsub("^/(usr/)?", "", so); printf "*%s\n", so }' \
        | sort -u \
        | xargs -r dpkg-query --search \
        | awk 'sub(":$", "", $1) { print $1 }' \
        | sort -u \
        | xargs -r apt-mark manual > /dev/null; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false; \
    rm -rf /var/lib/apt/lists/*; \
    php -m | grep -qx gd; \
    php -m | grep -qx pdo_mysql; \
    php -m | grep -qx zip

RUN groupadd -g "${GID}" "${USER}" \
 && useradd -u "${UID}" -g "${GID}" -M -d /nonexistent -s /usr/sbin/nologin "${USER}"

# PHP and Apache configuration. Port 8080 needs no privileges.
COPY docker/php/hardening.ini /usr/local/etc/php/conf.d/zz-hardening.ini
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/apache/hardening.conf /etc/apache2/conf-available/zz-hardening.conf
RUN set -eux; \
    mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    : > /etc/apache2/ports.conf; \
    a2enmod rewrite headers; \
    a2disconf serve-cgi-bin; \
    a2enconf zz-hardening

# Runtime state goes to /tmp, so the root filesystem can be read-only
ENV APACHE_RUN_USER=${USER} \
    APACHE_RUN_GROUP=${USER} \
    APACHE_RUN_DIR=/tmp \
    APACHE_LOCK_DIR=/tmp \
    APACHE_PID_FILE=/tmp/apache2.pid

WORKDIR /var/www/html

# The code belongs to root: the app user can read it but not change it
COPY . .
RUN rm -rf public/hot docker \
 && chmod -R u=rwX,go=rX . \
 && chown root:root .

COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

# Only storage is writable. The package manifest is generated here, because
# bootstrap/cache is read-only at runtime.
RUN set -eux; \
    mkdir -p \
        bootstrap/cache \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs; \
    php artisan package:discover; \
    rm -f storage/logs/*.log; \
    chown -R "${USER}:${USER}" storage

USER ${UID}:${GID}

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=10s --start-period=15s --retries=5 \
    CMD curl -fsS -o /dev/null http://127.0.0.1:8080/up || exit 1

CMD ["apache2-foreground"]
