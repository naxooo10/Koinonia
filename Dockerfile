FROM node:24-bookworm-slim AS frontend
WORKDIR /src
COPY package*.json .npmrc ./
RUN npm ci
COPY resources resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.4-apache
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libssl-dev unzip \
    && docker-php-ext-install mbstring pdo_mysql \
    && pecl install mongodb-1.21.5 \
    && docker-php-ext-enable mongodb \
    && a2disconf other-vhosts-access-log \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
    && printf '<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/koinonia.conf \
    && a2enconf koinonia \
    && printf 'expose_php=Off\ndisplay_errors=Off\nzend.exception_ignore_args=On\nupload_max_filesize=150M\npost_max_size=160M\nmax_input_time=300\n' > /usr/local/etc/php/conf.d/koinonia.ini \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/private bootstrap/cache \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
COPY infra/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY --chmod=755 infra/apache-cloud-error /usr/local/bin/apache-cloud-error
CMD ["sh", "infra/start.sh"]
COPY --from=frontend /src/public/build public/build
