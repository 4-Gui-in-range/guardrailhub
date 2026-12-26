#!/bin/sh
set -e

if [ -f artisan ]; then
    php artisan guardrail:cache-openapi --no-interaction >/dev/null 2>&1 || true
fi

exec docker-php-entrypoint "$@"
