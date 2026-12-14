#!/usr/bin/env bash
#
# Dijalankan di VPS setelah repo berada di commit target.
# Bisa juga dijalankan manual:
#   sudo bash deploy/remote-deploy.sh

set -euo pipefail

REPO="/root/project/wifi-billing"
EXPECTED_SHA="${1:-}"
LOG="$REPO/storage/logs/deploy.log"

cd "$REPO"
install -d -m 0775 "$REPO/storage/logs"

log() {
    printf '[%s] %s\n' "$(date -Is)" "$*" | tee -a "$LOG"
}

log "deploy started${EXPECTED_SHA:+ for $EXPECTED_SHA} (HEAD $(git rev-parse --short HEAD))"

# 1. Validasi sintaks PHP dan shell sebelum menyentuh dependency/runtime.
mapfile -d '' PHP_FILES < <(find app config public tests -name '*.php' -print0)
for file in "${PHP_FILES[@]}"; do
    php -l "$file" > /dev/null
done
php -l bin/console > /dev/null
for script in deploy/*.sh; do
    bash -n "$script"
done
log "lint OK"

# 2. Dependency produksi saja (PHPUnit dan dev tools tidak ikut terpasang).
export COMPOSER_ALLOW_SUPERUSER=1
composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader
log "composer install OK"

# 3. Terapkan schema (idempoten: CREATE TABLE IF NOT EXISTS).
php bin/console db:init
log "schema OK"

# 4. Pastikan aplikasi benar-benar bisa terhubung ke database.
php -r '
require "vendor/autoload.php";
$config = require "config/app.php";
App\Database::connect($config["database"])->query("SELECT 1");
'
log "database connection OK"

# 5. Direktori unggahan harus dapat ditulis oleh PHP-FPM.
chown -R www-data:www-data storage
find storage -type d -exec chmod 0775 {} \;
find storage -type f -exec chmod 0664 {} \;
log "storage permissions OK"

# 6. Bersihkan opcache dengan reload PHP-FPM.
systemctl reload php8.5-fpm
log "php8.5-fpm reloaded"

# 7. Smoke test halaman utama lewat Nginx (APP_URL diarahkan ke localhost).
APP_URL="$(php -r '
require "vendor/autoload.php";
$config = require "config/app.php";
echo rtrim((string) $config["url"], "/");
')"
APP_SCHEME="$(php -r 'echo parse_url($argv[1], PHP_URL_SCHEME) ?: "http";' "$APP_URL")"
APP_HOST="$(php -r 'echo parse_url($argv[1], PHP_URL_HOST) ?: "127.0.0.1";' "$APP_URL")"
APP_PORT="$(php -r 'echo parse_url($argv[1], PHP_URL_PORT) ?: ($argv[2] === "https" ? 443 : 80);' "$APP_URL" "$APP_SCHEME")"

BODY="$(curl -fsS --max-time 10 --resolve "$APP_HOST:$APP_PORT:127.0.0.1" "$APP_URL/")"
if ! grep -q "NetBill" <<< "$BODY"; then
    log "health check FAILED"
    exit 1
fi
log "health check OK"

log "deploy finished (HEAD $(git rev-parse HEAD))"
