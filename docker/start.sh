#!/bin/sh
set -e

echo "==> APP_URL is: $APP_URL"
echo "==> DB_CONNECTION is: $DB_CONNECTION"

echo "==> Running migrations..."
php artisan migrate --force

# Seed only if products table is empty (first deploy)
PRODUCT_COUNT=$(php artisan tinker --execute "echo \App\Models\Product::count();" 2>/dev/null | tr -d '[:space:]')
if [ "$PRODUCT_COUNT" = "0" ] || [ -z "$PRODUCT_COUNT" ]; then
    echo "==> Seeding database (first deploy)..."
    php artisan db:seed --force
else
    echo "==> Database already seeded ($PRODUCT_COUNT products found), skipping."
    echo "==> Running incremental seeders to fill any gaps..."
    php artisan db:seed --class=CategorySeeder --force
    php artisan db:seed --class=ProductSeeder --force
    php artisan db:seed --class=BannerSeeder --force
    php artisan db:seed --class=AdminSeeder --force
fi

echo "==> Caching config & routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Creating storage symlink..."
php artisan storage:link || true

echo "==> Starting services..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
