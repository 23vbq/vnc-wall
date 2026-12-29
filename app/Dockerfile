FROM php:8.4-apache

ARG BUILD_ENV
ARG UID=1000
ARG GID=1000

RUN a2enmod rewrite

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev libpq-dev \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install intl zip opcache pdo_pgsql

COPY docker/php.ini /usr/local/etc/php/php.ini

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer

RUN ln -snf /usr/share/zoneinfo/Europe/Warsaw /etc/localtime && \
    echo "Europe/Warsaw" > /etc/timezone

RUN groupmod -o -g "${GID}" www-data && usermod -o -u "${UID}" -g "${GID}" www-data

WORKDIR /var/www/html

COPY --chown=www-data:www-data . /var/www/html/
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

RUN if [ "$BUILD_ENV" != "dev" ] && [ -f composer.json ]; then \
        su www-data -s /bin/sh -c "composer install --no-interaction --no-scripts --optimize-autoloader --no-dev" && \
        su www-data -s /bin/sh -c "APP_ENV=prod php bin/console importmap:install" && \
        su www-data -s /bin/sh -c "APP_ENV=prod php bin/console tailwind:build --minify" && \
        su www-data -s /bin/sh -c "APP_ENV=prod php bin/console asset-map:compile"; \
    fi

COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

ENTRYPOINT ["/entrypoint.sh"]
