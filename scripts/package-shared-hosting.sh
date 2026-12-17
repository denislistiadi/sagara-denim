#!/usr/bin/env bash
#
# Membuat paket zip Sagara Denim untuk cPanel File Manager.
#
# Menghasilkan dua arsip siap upload di folder dist-hosting/:
#   - sagara-app.zip         -> isi folder aplikasi Laravel (tanpa public/)
#   - sagara-public_html.zip -> isi document root (public/ + build Vite)
#
# Skrip menjalankan `npm run build` dan
# `composer install --no-dev --optimize-autoloader` sebelum packaging.
# Setelah selesai, jalankan `composer install` lagi di lokal agar dependency
# pengembangan (phpunit, pint, dll.) kembali tersedia.
#
# Pemakaian:
#   ./scripts/package-shared-hosting.sh
#   ./scripts/package-shared-hosting.sh --app-folder sagara-denim
#   ./scripts/package-shared-hosting.sh --skip-build

set -euo pipefail

APP_FOLDER_NAME="sagara-app"
SKIP_BUILD=0
KEEP_STAGING=0

usage() {
    cat <<'USAGE'
Pemakaian: scripts/package-shared-hosting.sh [opsi]

Opsi:
  --app-folder <nama>   Nama folder aplikasi di hosting (default: sagara-app)
  --skip-build          Lewati npm run build dan pakai hasil build yang ada
  --keep-staging        Pertahankan folder staging sementara untuk inspeksi
  -h, --help            Tampilkan bantuan ini
USAGE
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --app-folder)
            if [[ $# -lt 2 || -z "$2" ]]; then
                echo "Opsi --app-folder membutuhkan nilai." >&2
                exit 1
            fi
            APP_FOLDER_NAME="$2"
            shift 2
            ;;
        --app-folder=*)
            APP_FOLDER_NAME="${1#*=}"
            shift
            ;;
        --skip-build)
            SKIP_BUILD=1
            shift
            ;;
        --keep-staging)
            KEEP_STAGING=1
            shift
            ;;
        -h|--help)
            usage
            exit 0
            ;;
        *)
            echo "Opsi tidak dikenal: $1" >&2
            usage >&2
            exit 1
            ;;
    esac
done

if [[ ! "$APP_FOLDER_NAME" =~ ^[A-Za-z0-9._-]+$ ]] || [[ "$APP_FOLDER_NAME" == "." || "$APP_FOLDER_NAME" == ".." ]]; then
    echo "Nama folder aplikasi tidak valid: $APP_FOLDER_NAME" >&2
    exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
OUTPUT_DIR="$REPO_ROOT/dist-hosting"
APP_ZIP="$OUTPUT_DIR/sagara-app.zip"
PUBLIC_ZIP="$OUTPUT_DIR/sagara-public_html.zip"
STAGING_ROOT="$(mktemp -d "${TMPDIR:-/tmp}/sagara-hosting-XXXXXX")"
STAGING_APP="$STAGING_ROOT/sagara-app"
STAGING_PUBLIC="$STAGING_ROOT/public_html"

cleanup() {
    if [[ "$KEEP_STAGING" -eq 1 ]]; then
        echo "Staging dipertahankan: $STAGING_ROOT"
    else
        rm -rf "$STAGING_ROOT"
    fi
}
trap cleanup EXIT

require_command() {
    if ! command -v "$1" >/dev/null 2>&1; then
        echo "Perintah '$1' tidak ditemukan di PATH." >&2
        exit 1
    fi
}

write_placeholder_gitignore() {
    mkdir -p "$1"
    printf '*\n!.gitignore\n' > "$1/.gitignore"
}

require_command npm
require_command composer
require_command php
require_command zip

echo "== Sagara Denim - packaging shared hosting =="
echo "Repo   : $REPO_ROOT"
echo "App    : /$APP_FOLDER_NAME"
echo "Output : $OUTPUT_DIR"
echo

if [[ "$SKIP_BUILD" -eq 0 ]]; then
    echo "> npm run build"
    (cd "$REPO_ROOT" && npm run build)
fi

if [[ ! -f "$REPO_ROOT/public/build/manifest.json" ]]; then
    echo "public/build/manifest.json tidak ditemukan. Jalankan npm run build terlebih dahulu." >&2
    exit 1
fi

echo "> composer install --no-dev --optimize-autoloader"
(
    cd "$REPO_ROOT"
    composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
)

mkdir -p "$STAGING_APP" "$STAGING_PUBLIC" "$OUTPUT_DIR"

app_items=(
    app
    bootstrap
    config
    database
    resources
    routes
    artisan
    composer.json
    composer.lock
    .env.example
)

for item in "${app_items[@]}"; do
    if [[ ! -e "$REPO_ROOT/$item" ]]; then
        echo "Item wajib tidak ditemukan: $item" >&2
        exit 1
    fi
    cp -R "$REPO_ROOT/$item" "$STAGING_APP/"
done

cp -R "$REPO_ROOT/vendor" "$STAGING_APP/vendor"

# Database SQLite lokal hanya untuk pengembangan; produksi memakai MySQL.
rm -f "$STAGING_APP"/database/*.sqlite

# File bootstrap/cache memuat path absolut mesin pengembang. Bersihkan agar
# Laravel membuat ulang cache package/service di server.
rm -rf "$STAGING_APP/bootstrap/cache"
write_placeholder_gitignore "$STAGING_APP/bootstrap/cache"

for storage_dir in \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs
do
    write_placeholder_gitignore "$STAGING_APP/$storage_dir"
done

cp -R "$REPO_ROOT/public/." "$STAGING_PUBLIC/"

# public/hot adalah penanda Vite dev server; jangan sampai ikut produksi.
rm -f "$STAGING_PUBLIC/hot"
rm -rf "$STAGING_PUBLIC/storage"

cat > "$STAGING_PUBLIC/index.php" <<PHP
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists(\$maintenance = __DIR__.'/../$APP_FOLDER_NAME/storage/framework/maintenance.php')) {
    require \$maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../$APP_FOLDER_NAME/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application \$app */
\$app = require_once __DIR__.'/../$APP_FOLDER_NAME/bootstrap/app.php';

// Document root cPanel adalah public_html, bukan folder public/ Laravel.
\$app->usePublicPath(__DIR__);

\$app->handleRequest(Request::capture());
PHP

rm -f "$APP_ZIP" "$PUBLIC_ZIP"

echo "> membuat sagara-app.zip"
(cd "$STAGING_APP" && zip -rq "$APP_ZIP" . -x '*.DS_Store' -x '__MACOSX/*')

echo "> membuat sagara-public_html.zip"
(cd "$STAGING_PUBLIC" && zip -rq "$PUBLIC_ZIP" . -x '*.DS_Store' -x '__MACOSX/*')

if command -v unzip >/dev/null 2>&1; then
    app_entries="$(unzip -Z1 "$APP_ZIP")"

    for required in \
        artisan \
        composer.json \
        composer.lock \
        .env.example \
        bootstrap/app.php \
        database/schema/mysql-initial.sql \
        storage/framework/cache/data/.gitignore \
        storage/framework/sessions/.gitignore \
        storage/framework/views/.gitignore \
        storage/logs/.gitignore \
        vendor/autoload.php
    do
        if ! grep -qxF "$required" <<< "$app_entries"; then
            echo "sagara-app.zip tidak memuat '$required'." >&2
            exit 1
        fi
    done

    if grep -Eq '^(node_modules/|\.git/|tests/|public/|\.env$|database/[^/]*\.sqlite$|bootstrap/cache/(packages|services)\.php$)' <<< "$app_entries"; then
        echo "sagara-app.zip memuat item yang seharusnya dikecualikan." >&2
        exit 1
    fi

    public_entries="$(unzip -Z1 "$PUBLIC_ZIP")"

    for required in index.php .htaccess favicon.svg robots.txt build/manifest.json; do
        if ! grep -qxF "$required" <<< "$public_entries"; then
            echo "sagara-public_html.zip tidak memuat '$required'." >&2
            exit 1
        fi
    done

    if grep -Eq '^(hot|storage/)$' <<< "$public_entries"; then
        echo "sagara-public_html.zip memuat item yang seharusnya dikecualikan." >&2
        exit 1
    fi
else
    echo "Peringatan: unzip tidak tersedia; verifikasi isi arsip dilewati." >&2
fi

if command -v sha256sum >/dev/null 2>&1; then
    app_hash="$(sha256sum "$APP_ZIP" | awk '{print $1}')"
    public_hash="$(sha256sum "$PUBLIC_ZIP" | awk '{print $1}')"
elif command -v shasum >/dev/null 2>&1; then
    app_hash="$(shasum -a 256 "$APP_ZIP" | awk '{print $1}')"
    public_hash="$(shasum -a 256 "$PUBLIC_ZIP" | awk '{print $1}')"
else
    app_hash="(sha256 tidak tersedia)"
    public_hash="(sha256 tidak tersedia)"
fi

app_size="$(du -h "$APP_ZIP" | awk '{print $1}')"
public_size="$(du -h "$PUBLIC_ZIP" | awk '{print $1}')"

echo
echo "== Selesai =="
echo "sagara-app.zip         $app_size  SHA256 $app_hash"
echo "sagara-public_html.zip $public_size  SHA256 $public_hash"
echo
echo "Upload kedua zip melalui cPanel File Manager, lalu ekstrak:"
echo "  sagara-app.zip         -> /home/<user>/$APP_FOLDER_NAME"
echo "  sagara-public_html.zip -> /home/<user>/public_html"
echo
echo "Jangan lupa jalankan 'composer install' lagi di lokal untuk"
echo "mengembalikan phpunit, pint, dan dependency pengembangan lainnya."
