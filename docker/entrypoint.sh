#!/bin/sh
# Dijalankan setiap container app start: siapkan key dan database, lalu jalankan Apache.
set -e

# APP_KEY kosong: buat sekali, simpan di volume agar tetap sama setelah restart atau rebuild.
if [ -z "$APP_KEY" ]; then
    KEY_FILE=storage/app/private/app.key
    [ -s "$KEY_FILE" ] || php artisan key:generate --show > "$KEY_FILE"
    APP_KEY=$(cat "$KEY_FILE")
    export APP_KEY
fi

# Password database bawaan ("splitbill") hanya pantas untuk lokal.
if [ "$APP_ENV" = "production" ] && [ "$DB_PASSWORD" = "splitbill" ]; then
    echo "PERINGATAN: DB_PASSWORD masih bawaan. Isi DB_PASSWORD di .env sebelum dipakai di server publik." >&2
fi

php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force

# Akun demo berpassword "password": hanya untuk coba-coba, jangan di server publik.
if [ "$SEED_DEMO" = "true" ]; then
    php artisan db:seed --class=DemoSeeder --force
fi

php artisan optimize

# Perintah di atas jalan sebagai root; kembalikan kepemilikan ke Apache.
chown -R www-data:www-data storage bootstrap/cache

exec docker-php-entrypoint "$@"
