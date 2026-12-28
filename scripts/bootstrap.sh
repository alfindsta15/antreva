#!/usr/bin/env bash
# Membuat proyek Laravel 11 lalu menimpa dengan kode ANTREVA (backend-overlay).
set -euo pipefail
cd "$(dirname "$0")/.."
if [ ! -d backend ]; then
  composer create-project laravel/laravel:^11.0 backend --prefer-dist
fi
cd backend
composer require laravel/sanctum --no-interaction
php artisan install:api --no-interaction || true
cp -R ../backend-overlay/. .
[ -f .env ] || cp .env.example .env
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=pgsql/; s/^# \?DB_HOST=.*/DB_HOST=127.0.0.1/; s/^# \?DB_PORT=.*/DB_PORT=5432/; s/^# \?DB_DATABASE=.*/DB_DATABASE=antreva/; s/^# \?DB_USERNAME=.*/DB_USERNAME=antreva/; s/^# \?DB_PASSWORD=.*/DB_PASSWORD=secret/' .env
php artisan key:generate
php artisan migrate --seed
echo "Selesai. Jalankan: php artisan serve  |  php artisan test"
