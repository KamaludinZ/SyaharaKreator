#!/bin/sh
# Dijalankan setiap kali container menyala (deploy pertama, redeploy, atau restart server).
set -eu

cd /var/www/html

ROLE="${CONTAINER_ROLE:-app}"
log() { echo "[syahara:$ROLE] $*"; }

# 1. Pengaman production: tolak menyala dengan pengaturan berbahaya.
if [ "${APP_ENV:-production}" = "production" ]; then
    case "${APP_KEY:-}" in
        base64:*) ;;
        *)
            log "GAGAL: APP_KEY kosong atau salah format. Buat dengan: echo \"base64:\$(openssl rand -base64 32)\""
            exit 1
            ;;
    esac
    case "${APP_DEBUG:-false}" in
        true|1|TRUE|True)
            log "GAGAL: APP_DEBUG=true di production akan membocorkan rahasia saat error. Ubah menjadi false."
            exit 1
            ;;
    esac
fi

# 2. Simpan konfigurasi & rute ke cache agar cepat (tidak menyentuh database).
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 3. Hanya container utama yang menjalankan migrasi: tunggu database, backup bila ada migrasi baru, lalu migrasi.
if [ "$ROLE" = "app" ] && [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    if [ "${BACKUP_BEFORE_MIGRATE:-true}" = "true" ]; then
        php artisan syahara:migrasi-aman --tunggu=90
    else
        php artisan syahara:migrasi-aman --tunggu=90 --tanpa-backup
    fi
fi

log "siap, menjalankan: $*"
exec "$@"
