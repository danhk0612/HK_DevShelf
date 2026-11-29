FROM node:24-alpine AS frontend
WORKDIR /src
COPY frontend/package*.json frontend/
RUN cd frontend && npm ci
COPY frontend/ frontend/
COPY scripts/copy-build.mjs scripts/copy-build.mjs
ARG BASE_PATH=""
ENV BASE_PATH=$BASE_PATH
RUN npm run build --prefix frontend

FROM php:8.4-apache-bookworm AS runtime
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libonig-dev libxml2-dev libcurl4-openssl-dev unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j2 pdo_mysql mbstring dom gd curl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/devshelf
COPY composer.json composer.lock LICENSE THIRD_PARTY_NOTICES.txt ./
RUN chmod 0644 LICENSE THIRD_PARTY_NOTICES.txt
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY backend/ backend/
COPY config/example.php config/example.php
COPY public/api.php public/.htaccess public/
COPY --from=frontend /src/public/ public/
# NAS ACL-backed sources may arrive with POSIX mode 000. Normalize only
# image-owned application files; never change the host tree or mounted data.
RUN test -s public/api.php && test -s public/.htaccess && test -s backend/bin/console.php \
    && chgrp -R www-data backend config public \
    && find backend config public -type d -exec chmod 0750 {} + \
    && find backend config public -type f -exec chmod 0640 {} +
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/configure-apache.php /usr/local/bin/devshelf-configure.php
COPY deploy/entrypoint.sh /usr/local/bin/devshelf-entrypoint
COPY deploy/healthcheck.php /usr/local/bin/devshelf-healthcheck.php
COPY deploy/php.ini /usr/local/etc/php/conf.d/devshelf.ini
RUN chmod 0755 /usr/local/bin/devshelf-entrypoint \
    && chmod 0644 /usr/local/bin/devshelf-configure.php /usr/local/bin/devshelf-healthcheck.php \
       /etc/apache2/sites-available/000-default.conf /usr/local/etc/php/conf.d/devshelf.ini
RUN composer dump-autoload --no-dev --classmap-authoritative && mkdir -p storage && chown www-data:www-data storage
ENV DEVSHELF_STORAGE=/var/www/devshelf/storage
VOLUME /var/www/devshelf/storage
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=3s CMD ["php", "/usr/local/bin/devshelf-healthcheck.php"]
CMD ["devshelf-entrypoint"]
