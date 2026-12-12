#!/bin/sh
# Container entrypoint: prepare the environment, migrate, warm caches, then run nginx, PHP-FPM,
# the scheduler and the queue worker under supervisord.
set -e
cd /var/www/html

# Render's generated secrets are plain base64; Laravel wants the "base64:" prefix on APP_KEY.
case "${APP_KEY:-}" in
  "") echo "APP_KEY is not set. Set it in the host's environment (php artisan key:generate --show)." >&2; exit 1 ;;
  base64:*) ;;
  *) export APP_KEY="base64:${APP_KEY}" ;;
esac

# Links in WhatsApp messages and e-mails use APP_URL; Render tells us our public address.
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT}}}"

# A mounted disk arrives owned by root.
mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache

# The database can take a moment to accept connections after a deploy.
tries=0
until php artisan migrate --force --no-interaction; do
  tries=$((tries + 1))
  if [ "$tries" -ge 10 ]; then echo "Database not reachable, giving up." >&2; exit 1; fi
  echo "Waiting for the database (attempt $tries)..."
  sleep 3
done

# Hosted demos: load the demo institution once, on an empty database.
if [ "${SEED_DEMO:-false}" = "true" ]; then
  php artisan demo:seed-if-empty --no-interaction
fi

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan optimize --no-interaction
php artisan filament:optimize --no-interaction || true
chown -R www-data:www-data storage bootstrap/cache

envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf

exec supervisord -c /etc/supervisord.conf
