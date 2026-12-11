#!/bin/sh
set -eu

# Construct the URI without exposing credentials or mishandling special characters.
database_url="$(php -r '
    foreach (["APP_SECRET"] as $name) {
        if (strlen((string) getenv($name)) < 32) {
            fwrite(STDERR, "$name must contain at least 32 characters.\n");
            exit(1);
        }
    }
    printf("postgresql://%s:%s@database:5432/%s?serverVersion=16&charset=utf8",
        rawurlencode(getenv("POSTGRES_USER")),
        rawurlencode(getenv("POSTGRES_PASSWORD")),
        rawurlencode(getenv("POSTGRES_DB")));
')"
export DATABASE_URL="$database_url"

mkdir -p /app/var/cache /app/var/data
php bin/console cache:warmup --no-interaction

exec docker-php-entrypoint "$@"
