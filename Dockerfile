FROM composer:2 AS composer

FROM php:8.6-apache AS base

WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libicu-dev \
        libonig-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install intl mbstring pdo_mysql zip \
    && a2enmod rewrite headers \
    && printf "ServerName localhost\n" > /etc/apache2/conf-available/servername.conf \
    # Do not advertise Apache/PHP versions to scanners (zz- so it loads after Debian security.conf).
    && printf "ServerTokens Prod\nServerSignature Off\nTraceEnable Off\n" > /etc/apache2/conf-available/zz-security-hardening.conf \
    && printf "expose_php = Off\n" > /usr/local/etc/php/conf.d/zz-security.ini \
    && printf "upload_max_filesize = 5M\npost_max_size = 8M\n" > /usr/local/etc/php/conf.d/uploads.ini \
    && a2enconf servername zz-security-hardening \
    && rm -rf /var/lib/apt/lists/*

# OPcache is built into PHP 8.5+, no ext install needed.
# Composer ships in the image so `docker compose exec app composer …` works (see AGENTS.md).
COPY --from=composer /usr/bin/composer /usr/bin/composer

FROM base AS app

COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint

# Install dependencies against this image's PHP so platform checks are real
# (no --ignore-platform-reqs). Manifests first for better layer caching.
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY . .
# Frontend assets are pre-compiled and committed under public/ (brought in by COPY . .)

RUN composer dump-autoload --no-dev --optimize --no-interaction \
    && chmod +x /usr/local/bin/docker-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

ENTRYPOINT ["docker-entrypoint"]
CMD ["apache2-foreground"]
