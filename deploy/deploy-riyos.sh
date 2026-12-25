#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/var/www/stagelink"
BACKEND_DIR="$APP_DIR/backend"
WEB_DIR="$APP_DIR/apps/web"

echo "==> 1. Backend (Laravel)"
cd "$BACKEND_DIR"
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwx storage bootstrap/cache

echo "==> 2. Frontend (Next.js)"
cd "$WEB_DIR"
npm ci
npm run build

if pm2 describe stagelink-web >/dev/null 2>&1; then
  pm2 restart stagelink-web
else
  pm2 start npm --name "stagelink-web" -- start
fi
pm2 save

echo "==> 3. Nginx"
sudo nginx -t
sudo systemctl reload nginx

echo "==> Done! Verify https://riyos.io and https://riyos.io/api/health"
