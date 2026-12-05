FROM serversideup/php:8.3-fpm-nginx

USER root

RUN install-php-extensions \
    pdo_mysql \
    intl \
    bcmath \
    gd \
    zip \
    exif \
    pcntl

ENV COMPOSER_HOME=/tmp/composer
ENV NGINX_HTTP_PORT=10000

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .

RUN mkdir -p bootstrap/cache \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    /tmp/composer \
    && chown -R www-data:www-data bootstrap/cache storage /tmp/composer

USER www-data

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

EXPOSE 10000