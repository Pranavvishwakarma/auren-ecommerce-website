#!/bin/sh
set -e

echo "==> APP_URL is: $APP_URL"
echo "==> DB_CONNECTION is: $DB_CONNECTION"

echo "==> Running migrations..."
php artisan migrate --force

echo "==> Seeding core data (categories, products, banners, admin)..."
php artisan db:seed --class=CategorySeeder --force
php artisan db:seed --class=ProductSeeder --force
php artisan db:seed --class=BannerSeeder --force
php artisan db:seed --class=CouponSeeder --force
php artisan db:seed --class=AdminSeeder --force

echo "==> Caching config & routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Creating storage symlink..."
php artisan storage:link || true

echo "==> Starting services..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
