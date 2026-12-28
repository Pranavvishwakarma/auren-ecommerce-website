#!/bin/sh
set -e

echo "==> APP_URL is: $APP_URL"
echo "==> DB_CONNECTION is: $DB_CONNECTION"

echo "==> Running migrations..."
php artisan migrate --force

echo "==> Seeding core data..."
php artisan db:seed --class=CategorySeeder --force
php artisan db:seed --class=ProductSeeder --force
php artisan db:seed --class=BannerSeeder --force
php artisan db:seed --class=CouponSeeder --force

echo "==> Ensuring admin account..."
php artisan tinker --execute "
use App\Models\User;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Support\Facades\Hash;

\$admin = User::firstOrNew(['email' => 'admin@auren.com']);
\$admin->name = 'AUREN Admin';
\$admin->password = Hash::make('Admin@1234');
\$admin->role = UserRole::Admin;
\$admin->status = UserStatus::Active;
\$admin->email_verified_at = now();
\$admin->save();
echo 'Admin ready: admin@auren.com / Admin@1234';
"

echo "==> Caching config & routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Creating storage symlink..."
php artisan storage:link || true

echo "==> Starting services..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
