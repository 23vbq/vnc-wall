#!/bin/bash
set -e

echo "BUILD_ENV: $BUILD_ENV"

if [ -f composer.json ]; then
    if [ "$BUILD_ENV" = "dev" ]; then
        su www-data -s /bin/sh -c "composer install --no-interaction"
    fi
    su www-data -s /bin/sh -c "php bin/console cache:clear"
    if [ "$BUILD_ENV" = "dev" ]; then
        su www-data -s /bin/sh -c "php bin/console tailwind:build --watch" &
    fi
fi

exec docker-php-entrypoint apache2-foreground
