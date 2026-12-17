# Sagara Denim

Aplikasi internal manajemen produksi celana jeans: perintah produksi, antrean
lima tahap, stok bahan dan aksesoris, laporan produksi dengan export CSV, serta
data master pelanggan, produk, dan pengguna.

Repositori ini kini berupa **monolith Laravel 12 + Inertia.js v2 + Vue 3
(TypeScript)** yang disiapkan untuk **shared hosting cPanel**. Tidak ada
Node.js, Docker, Redis, atau worker permanen di server produksi; aset Vite
di-build di komputer lokal dan diunggah sebagai file statis.

## Arsitektur

```text
Browser
  │  cookie sesi httpOnly + CSRF
  ▼
Laravel 12
  ├─ Inertia.js v2 ── Vue 3 + TypeScript
  ├─ Controller / Service / Policy
  ├─ Session & cache berbasis database
  └─ Queue sync (tanpa worker)
        │
        ▼
   MySQL / MariaDB
```

- Routing halaman sepenuhnya memakai Inertia; tidak ada API JSON terpisah untuk
  kebutuhan tabel atau form.
- Endpoint JSON hanya untuk opsi async (`/options/*`) dan streaming CSV
  (`/laporan/export`).
- Seluruh primary key tabel domain memakai UUID.
- Session, cache, rate limit login, dan queue mengikuti konfigurasi shared
  hosting: `SESSION_DRIVER=database`, `CACHE_STORE=database`,
  `QUEUE_CONNECTION=sync`, timezone `Asia/Jakarta`.
- Aset frontend (font Plus Jakarta Sans, ikon `@mdi/js`, CSS, dan JavaScript)
  dibundel oleh Vite ke `public/build`.

## Cakupan fitur

| Modul | Rute | Akses | Kemampuan |
| --- | --- | --- | --- |
| Dashboard | `/` | Semua peran | KPI produksi, output tujuh hari, reject per tahap, pipeline, deadline, stok kritis |
| Perintah Produksi | `/perintah-produksi` | Semua peran; tulis admin/operator | Daftar/filter, form multi-item, detail, timeline, log, transisi, arsip |
| Antrean Produksi | `/antrean-produksi` | Semua peran | Papan lima tahap dengan pencarian dan filter prioritas |
| Bahan & Aksesoris | `/bahan` | Semua peran; master admin, mutasi admin/operator | Inventori, status stok, master bahan, mutasi masuk/keluar/penyesuaian, riwayat |
| Laporan Produksi | `/laporan` | Semua peran | Filter periode/tahap/perintah, rekap harian/tahap, log, export CSV |
| Pelanggan | `/pelanggan` | Semua peran; tulis admin | CRUD data master dengan nonaktivasi |
| Produk | `/produk` | Semua peran; tulis admin | CRUD model produk dengan nonaktivasi |
| Pengguna | `/pengguna` | Admin | Manajemen akun, peran, reset sandi, nonaktivasi |
| Design System | `/design-system` | Developer | Dokumentasi token, komponen, dan pola UI |

Seluruh rute selain `/login` berada di balik autentikasi dan pemeriksaan akun
aktif. Peran yang tersedia: `admin`, `operator`, dan `qc`.

## Teknologi

| Bagian | Pilihan |
| --- | --- |
| Framework | Laravel 12, PHP 8.2+ |
| Halaman | Inertia.js v2, Vue 3.5, TypeScript |
| UI | Reka UI, `@mdi/js`, Plus Jakarta Sans, Tailwind CSS v4 pelengkap |
| Build | Vite 6, `laravel-vite-plugin`, `vue-tsc` |
| Database | MySQL 8.0+ / MariaDB 10.6+ |
| Autentikasi | Session guard Laravel, cookie `httpOnly`, CSRF, rate limit login |
| Deployment | Shared hosting cPanel via File Manager & phpMyAdmin |

## Struktur repositori

```text
sagara-denim/
├─ .github/workflows/ci.yml       # CI Laravel + Vue
├─ app/                           # controller, middleware, model, service, policy
├─ bootstrap/                     # bootstrap Laravel dan cache framework
├─ config/                        # konfigurasi aplikasi, sesi, cache, database
├─ database/
│  ├─ factories/                  # factory model
│  ├─ migrations/                 # migration MySQL
│  ├─ schema/mysql-initial.sql    # skema siap impor phpMyAdmin
│  └─ seeders/                    # seeder data demo
├─ docs/deploy-cpanel.md          # panduan deploy shared hosting
├─ public/                        # document root Laravel + hasil build Vite
├─ resources/
│  ├─ css/                        # 15 stylesheet sumber + app.css
│  ├─ js/                         # Vue pages, komponen, tipe, dan util
│  └─ views/app.blade.php         # root template Inertia
├─ routes/web.php                 # rute halaman, aksi, options, export
├─ scripts/
│  ├─ package-shared-hosting.ps1  # packaging Windows
│  └─ package-shared-hosting.sh   # packaging Linux/macOS/Git Bash
├─ storage/                       # log, cache, session, view
├─ tests/                         # Feature dan Unit test
├─ artisan
├─ composer.json
└─ package.json
```

## Setup lokal

Prasyarat:

- PHP 8.2+ dengan ekstensi umum Laravel (`mbstring`, `openssl`, `pdo_mysql`,
  `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`).
- Composer 2.
- Node.js 22 dan npm.
- MySQL 8.0+ atau MariaDB 10.6+. SQLite dapat dipakai untuk eksperimen lokal.

Langkah:

```powershell
# 1. Dependency
composer install
npm ci

# 2. Environment
Copy-Item .env.example .env
php artisan key:generate

# 3. Sesuaikan kredensial database di .env
#    DB_DATABASE=sagara_denim
#    DB_USERNAME=root
#    DB_PASSWORD=

# 4. Skema dan data demo
php artisan migrate --seed

# 5. Aset frontend
npm run build
```

Jalankan aplikasi:

```powershell
# Terminal 1
php artisan serve

# Terminal 2 (opsional saat mengembangkan UI)
npm run dev
```

Buka <http://127.0.0.1:8000>. Untuk pengembangan, Vite dev server akan dipakai
otomatis melalui file `public/hot`; jalankan `npm run build` sebelum menguji
mode produksi atau membuat paket hosting.

Jika memakai SQLite:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Buat file database terlebih dahulu (`New-Item database/database.sqlite` di
PowerShell atau `touch database/database.sqlite` di Linux/macOS), lalu jalankan
`php artisan migrate --seed`.

## Akun demo seeder

`php artisan migrate --seed` membuat tiga akun untuk pengembangan dan
pengujian:

| Peran | Email | Sandi |
| --- | --- | --- |
| Admin | `admin@sagara.co.id` | `Admin#2026` |
| Operator | `operator@sagara.co.id` | `Operator#2026` |
| QC | `qc@sagara.co.id` | `QC#2026` |

Kredensial dapat diubah lewat variabel `SEED_*` di `.env`. Seeder demo menolak
berjalan saat `APP_ENV=production`; untuk produksi gunakan blok admin opsional
di `database/schema/mysql-initial.sql`, lalu ganti sandi setelah login pertama.

## Pengujian dan quality gate

Dari root repositori:

```powershell
php artisan test --compact
./vendor/bin/pint --test
npx vue-tsc --noEmit
npm run build
```

CI di [`.github/workflows/ci.yml`](.github/workflows/ci.yml) menjalankan
rangkaian yang sama pada PHP 8.2 dan Node.js 22 untuk setiap push ke `main` dan
pull request.

## Build dan packaging shared hosting

```powershell
# Windows
powershell -ExecutionPolicy Bypass -File scripts/package-shared-hosting.ps1
```

```bash
# Linux / macOS (perlu perintah zip dan unzip)
./scripts/package-shared-hosting.sh
```

Kedua skrip menghasilkan:

- `dist-hosting/sagara-app.zip` — inti aplikasi Laravel beserta `vendor/`
  hasil `composer install --no-dev --optimize-autoloader`, tanpa
  `node_modules/`, `.git/`, `.env`, `tests/`, dan `public/`.
- `dist-hosting/sagara-public_html.zip` — seluruh isi `public/` termasuk
  `build/`, `.htaccess`, ikon, dan `robots.txt`, dengan `index.php` yang sudah
  diarahkan ke folder aplikasi dan memanggil `$app->usePublicPath(__DIR__)`.

Setelah packaging, jalankan `composer install` lagi di lokal agar `phpunit`,
`pint`, dan dependency pengembangan lain tersedia kembali.

Panduan lengkap langkah deploy, pembuatan database, konfigurasi `.env`, cron
job, dan verifikasi kesehatan tersedia di
[`docs/deploy-cpanel.md`](docs/deploy-cpanel.md).

## Keamanan produksi

- Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_KEY` baru.
- Aktifkan HTTPS dan `SESSION_SECURE_COOKIE=true`.
- Gunakan kredensial database khusus dengan privilege seperlunya.
- Jangan menjalankan seeder demo di produksi.
- Jangan commit `.env`, `vendor/`, `node_modules/`, atau `dist-hosting/`.
- Batasi akses File Manager dan ganti sandi admin awal setelah login.
- Header keamanan, CSP, HSTS, rate limit login, dan otorisasi peran sudah
  diterapkan aplikasi; lihat [`SECURITY.md`](SECURITY.md) untuk pelaporan.

## Lisensi

Proyek ini **source-available, bukan open source**. Copyright (c) 2026 Sagara
Denim. Seluruh hak dilindungi.

Kode boleh dilihat, diklon, dan dijalankan secara lokal hanya untuk evaluasi.
Penggunaan produksi, penggunaan komersial, modifikasi, dan redistribusi
memerlukan izin tertulis dari Sagara Denim. Nama dan logo Sagara Denim tidak
dilisensikan untuk penggunaan pihak lain. Teks lengkap ada di [`LICENSE`](LICENSE).
