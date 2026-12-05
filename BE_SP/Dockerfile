FROM serversideup/php:8.3-fpm-nginx

USER root

RUN install-php-extensions \
    pdo_mysql \
    intl \
    bcmath \
    gd \
    zip \
    exif \
    pcntl \
    && mkdir -p /tmp/composer \
    && chown -R www-data:www-data /tmp/composer

ENV COMPOSER_HOME=/tmp/composer
ENV NGINX_HTTP_PORT=10000

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .

USER www-data

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

EXPOSE 10000