#!/bin/sh
set -e

echo "==> APP_URL is: $APP_URL"
echo "==> DB_CONNECTION is: $DB_CONNECTION"

echo "==> Running migrations..."
php artisan migrate --force

# Seed only if categories table is empty (first deploy)
CATEGORY_COUNT=$(php artisan tinker --execute "echo \App\Models\Category::count();" 2>/dev/null | tr -d '[:space:]')
if [ "$CATEGORY_COUNT" = "0" ] || [ -z "$CATEGORY_COUNT" ]; then
    echo "==> Seeding database..."
    php artisan db:seed --force
else
    echo "==> Database already seeded ($CATEGORY_COUNT categories found), skipping."
fi

echo "==> Caching config & routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Creating storage symlink..."
php artisan storage:link || true

echo "==> Starting services..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
