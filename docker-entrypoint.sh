#!/bin/sh
set -e

echo "==> DOKUN container starting"

# If the platform did not provide an APP_KEY, generate an ephemeral one so the
# application can boot. Sessions/cookies are reset on restart in that case;
# set APP_KEY in the Render dashboard for persistence.
if [ -z "${APP_KEY:-}" ]; then
    APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    export APP_KEY
    echo "==> WARNING: APP_KEY was not set. Generated an ephemeral key for this instance."
fi

# Make sure Laravel can write to its runtime directories.
mkdir -p \
    storage/app/public \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache \
    storage/logs \
    bootstrap/cache

# Public storage symlink (serves uploaded images).
rm -f public/storage
php artisan storage:link --force || true

# Drop any stale cache baked / left from a previous build.
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Discover packages now that the environment (APP_KEY, DB, ...) is available.
php artisan package:discover --ansi || true

# Run migrations, retrying while the database warms up.
echo "==> Running migrations..."
attempt=0
until php artisan migrate --force; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 10 ]; then
        echo "==> Migrations still failing after ${attempt} attempts, continuing anyway."
        break
    fi
    echo "==> Database not ready, retrying in 5s (${attempt}/10)..."
    sleep 5
done

# Seed only on a fresh database (seeders are idempotent, but this avoids doing
# the work on every restart of a free-tier instance).
seed_count="$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tr -dc '0-9')"
if [ -z "$seed_count" ] || [ "$seed_count" = "0" ]; then
    echo "==> Seeding initial data..."
    php artisan db:seed --force || echo "==> Seed skipped or failed (non-blocking)."
else
    echo "==> Database already seeded (${seed_count} users), skipping seed."
fi

# Admin account from environment (idempotent, safe on every boot).
if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
    php artisan dokun:sync-admin || echo "==> Admin sync failed (non-blocking)."
fi

# One-time hardening: replace known demo passwords with random ones.
if [ "${SECURE_DEMO_PASSWORDS:-false}" = "true" ]; then
    php artisan dokun:secure-demo-passwords || echo "==> Demo password hardening failed (non-blocking)."
fi

# Cache config & routes for performance. Views compile on demand.
php artisan config:cache || true
php artisan route:cache || true

# Run the queue worker and the scheduler inside the web container so the free
# plan does not need extra paid services. Disable with RUN_QUEUE_WORKER=false
# / RUN_SCHEDULER=false if you move them to dedicated Render services later.
if [ "${RUN_QUEUE_WORKER:-true}" = "true" ]; then
    echo "==> Starting queue worker (background)"
    (
        while true; do
            php artisan queue:work --sleep=3 --tries=3 --timeout=120
            echo "==> Queue worker exited, restarting in 2s..."
            sleep 2
        done
    ) &
fi

if [ "${RUN_SCHEDULER:-true}" = "true" ]; then
    echo "==> Starting scheduler (background)"
    (
        while true; do
            php artisan schedule:work
            echo "==> Scheduler exited, restarting in 5s..."
            sleep 5
        done
    ) &
fi

echo "==> Starting server on 0.0.0.0:${PORT:-8080}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
