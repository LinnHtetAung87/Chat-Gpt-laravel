#!/bin/sh
set -e
cd /var/www/html

# Create .env on first boot (the image ships without one).
# Real environment variables set on Render take precedence over .env.
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Production defaults for this Render deployment.
sed -i 's|^APP_NAME=.*|APP_NAME="Chat GPT Laravel"|' .env
sed -i 's|^APP_ENV=.*|APP_ENV=production|' .env
sed -i 's|^APP_DEBUG=.*|APP_DEBUG=false|' .env
sed -i 's|^APP_URL=.*|APP_URL=https://chat-gpt-laravel.onrender.com|' .env
sed -i 's|^LOG_CHANNEL=.*|LOG_CHANNEL=stderr|' .env
# Empty secret lines in .env can shadow real Render env vars; remove them.
sed -i '/^DATABASE_URL=$/d; /^OPENROUTER_API_KEY=$/d; /^OPENAI_API_KEY=$/d' .env

if [ -n "$DATABASE_URL" ]; then
    # Persistent Postgres (Neon) via Render env var
    sed -i 's|^DB_CONNECTION=.*|DB_CONNECTION=pgsql|' .env
    sed -i 's|^DB_PORT=.*|DB_PORT=5432|' .env
else
    # Ephemeral SQLite fallback: database works, but data is lost on
    # redeploy/restart until DATABASE_URL is set on Render.
    sed -i 's|^DB_CONNECTION=.*|DB_CONNECTION=sqlite|' .env
    sed -i 's|^DB_DATABASE=.*|DB_DATABASE=/var/www/html/database/database.sqlite|' .env
    touch database/database.sqlite
fi

# Laravel runtime directories
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache

# APP_KEY: prefer the persistent Render env var so sessions survive redeploys
if [ -n "$APP_KEY" ]; then
    if grep -q '^APP_KEY=' .env; then
        sed -i "s|^APP_KEY=.*|APP_KEY=$APP_KEY|" .env
    else
        echo "APP_KEY=$APP_KEY" >> .env
    fi
elif ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

# Migrations must not stop the site booting if the database is
# unreachable; chat and the homepage work without a database.
php artisan migrate --force || true

chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
