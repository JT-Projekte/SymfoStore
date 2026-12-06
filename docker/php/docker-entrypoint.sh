#!/bin/sh
set -e

# Runs for php-fpm, the messenger worker and any bin/console command.
if [ "$1" = 'php-fpm' ] || [ "$1" = 'php' ] || [ "$1" = 'bin/console' ]; then
    if [ "$APP_ENV" != 'prod' ] && [ ! -f vendor/autoload_runtime.php ]; then
        composer install --prefer-dist --no-progress --no-interaction
    fi

    mkdir -p var/cache var/log var/storage/private public/media/uploads

    # Wait for the database (up to 60 s).
    if grep -q ^DATABASE_URL= .env 2>/dev/null || [ -n "$DATABASE_URL" ]; then
        ATTEMPTS=60
        until [ $ATTEMPTS -eq 0 ] || php bin/console dbal:run-sql -q "SELECT 1" >/dev/null 2>&1; do
            ATTEMPTS=$((ATTEMPTS - 1))
            echo "Waiting for the database… ($ATTEMPTS)"
            sleep 1
        done
        if [ $ATTEMPTS -eq 0 ]; then
            echo 'The database is not reachable:'
            php bin/console dbal:run-sql "SELECT 1" || true
            exit 1
        fi
    fi

    # Only the php-fpm container migrates; workers wait for it via depends_on.
    if [ "$1" = 'php-fpm' ] && [ "${RUN_MIGRATIONS:-1}" = '1' ]; then
        # Migrations + new defaults; on a fresh database this only points to /install.
        php bin/console symfostore:install --upgrade-only --no-interaction
        if [ "${LOAD_DEMO_DATA:-0}" = '1' ]; then
            php bin/console symfostore:demo:load --if-empty --no-interaction
        fi
        if [ "$APP_ENV" = 'prod' ]; then
            php bin/console cache:warmup --no-interaction
        else
            php bin/console tailwind:build || true
        fi
    fi

    setfacl -R -m u:www-data:rwX -m u:"$(whoami)":rwX var public/media 2>/dev/null || true
    setfacl -dR -m u:www-data:rwX -m u:"$(whoami)":rwX var public/media 2>/dev/null || true
fi

exec docker-php-entrypoint "$@"
