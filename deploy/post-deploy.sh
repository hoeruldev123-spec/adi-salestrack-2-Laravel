#!/usr/bin/env bash
# Dijalankan di server Hostinger oleh GitHub Actions setelah rsync.
# Pemakaian: post-deploy.sh <APP_DIR> [PUBLIC_PATH] [PHP_BIN]
set -euo pipefail

APP_DIR="${1:?APP_DIR wajib}"
PUBLIC_PATH="${2:-}"
PHP_BIN="${3:-php}"

cd "$APP_DIR"

# --- Pilih PHP CLI >= 8.4 (Laravel 13 + composer.lock butuh 8.4) ---
php_ok() { "$1" -r 'exit(version_compare(PHP_VERSION, "8.4.0", ">=") ? 0 : 1);' >/dev/null 2>&1; }
if ! php_ok "$PHP_BIN"; then
  for c in /opt/alt/php85/usr/bin/php /opt/alt/php84/usr/bin/php /usr/local/bin/php84 php8.4; do
    if php_ok "$c"; then PHP_BIN="$c"; break; fi
  done
fi
php_ok "$PHP_BIN" || { echo "ERROR: PHP CLI >= 8.4 tidak ditemukan. Set variable PHP_BIN di GitHub."; exit 1; }
echo "PHP: $($PHP_BIN -r 'echo PHP_VERSION;') ($PHP_BIN)"

# --- Folder storage (tidak ikut rsync agar data/log di server aman) ---
mkdir -p storage/app/public storage/app/private \
         storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache

if [ ! -f .env ]; then
  echo "ERROR: $APP_DIR/.env belum ada. Buat dulu dari deploy/hostinger.env.example (lihat docs/DEPLOY-HOSTINGER.md)."
  exit 1
fi

if ! grep -qE '^APP_KEY=base64:.+' .env; then
  "$PHP_BIN" artisan key:generate --force
fi

"$PHP_BIN" artisan migrate --force
[ -e public/storage ] || "$PHP_BIN" artisan storage:link || true

"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize
"$PHP_BIN" artisan queue:restart || true

# --- Arahkan folder subdomain ke public/ Laravel (opsional) ---
if [ -n "$PUBLIC_PATH" ]; then
  TARGET="$APP_DIR/public"
  if [ -L "$PUBLIC_PATH" ]; then
    [ "$(readlink "$PUBLIC_PATH")" = "$TARGET" ] || ln -sfn "$TARGET" "$PUBLIC_PATH"
  elif [ -d "$PUBLIC_PATH" ]; then
    # Pengaman: hanya ganti folder yang masih berisi file bawaan Hostinger.
    extra=$(find "$PUBLIC_PATH" -mindepth 1 -maxdepth 1 \
      ! -name 'default.php' ! -name 'index.html' ! -name 'index.php' \
      ! -name '.htaccess' ! -name '.well-known' ! -name '.user.ini' | head -n 1)
    if [ -n "$extra" ]; then
      echo "ERROR: $PUBLIC_PATH berisi file lain ($extra). Tidak diubah demi keamanan."
      echo "Pastikan PUBLIC_PATH adalah folder subdomain salestrack, bukan folder website lain."
      exit 1
    fi
    mv "$PUBLIC_PATH" "$PUBLIC_PATH.bak-$(date +%Y%m%d%H%M%S)"
    ln -s "$TARGET" "$PUBLIC_PATH"
  else
    mkdir -p "$(dirname "$PUBLIC_PATH")"
    ln -s "$TARGET" "$PUBLIC_PATH"
  fi
  echo "Subdomain root: $PUBLIC_PATH -> $TARGET"
fi

"$PHP_BIN" artisan up
echo "Deploy selesai."
