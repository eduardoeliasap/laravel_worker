#!/bin/sh
set -e

echo "[worker] Iniciando queue:work contra Redis (${REDIS_HOST:-redis}:${REDIS_PORT:-6379})..."

exec php artisan queue:work redis \
    --sleep=3 \
    --tries=3 \
    --timeout=60 \
    --max-jobs=1000 \
    --max-time=3600
