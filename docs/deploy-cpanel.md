# Deploy Sagara Denim ke Shared Hosting cPanel

Panduan ini menjelaskan deploy aplikasi Laravel 12 + Inertia.js v2 + Vue 3 ke
shared hosting cPanel **tanpa SSH, Node.js, Docker, Redis, atau worker
permanen**. Seluruh dependency PHP dan aset frontend sudah dibundel di dalam
dua arsip zip yang dibuat dari komputer lokal.

Alur ringkas:

```text
database/schema/mysql-initial.sql  -> phpMyAdmin
dist-hosting/sagara-app.zip        -> /home/<user>/sagara-app
dist-hosting/sagara-public_html.zip-> /home/<user>/public_html (document root)
```

> **Penting:** ekstrak isi arsip, bukan foldernya. Kedua zip dibuat dengan isi
> di root arsip sehingga bisa langsung diekstrak ke folder tujuan.

## 0. Prasyarat

Di komputer lokal:

- PHP 8.2+ dan Composer.
- Node.js 22 dan npm.
- `zip` dan `unzip` bila memakai skrip Bash di Linux/macOS.
- Akses ke repositori ini beserta dependency yang sudah terpasang
  (`composer install`, `npm ci`).

Di cPanel:

- PHP 8.2 atau lebih baru. Pilih versi tersebut di **MultiPHP Manager** atau
  **Select PHP Version**.
- Ekstensi PHP: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`,
  `mbstring`, `openssl`, `pdo_mysql`, `session`, `tokenizer`, `xml`, dan
  `zip` bila tersedia.
- MySQL/MariaDB dan phpMyAdmin.
- File Manager dengan opsi **Show Hidden Files (dotfiles)** aktif.
- Cron Jobs (disarankan) untuk pembersihan data kedaluwarsa.

## 1. Buat database dan impor skema

1. Masuk ke **cPanel > MySQL Databases**.
2. Buat database, misalnya `sagara_denim`. cPanel biasanya menambahkan prefix
   akun, sehingga nama lengkapnya menjadi `namauser_sagara_denim`.
3. Buat user database, misalnya `sagara_app`, dengan sandi yang kuat.
4. Tambahkan user tersebut ke database dan beri **ALL PRIVILEGES**.
5. Catat tiga nilai berikut untuk `.env`:
   - nama database lengkap,
   - username lengkap,
   - password.

6. Buka **cPanel > phpMyAdmin**, pilih database yang baru dibuat.
7. Klik tab **Import**, pilih file `database/schema/mysql-initial.sql`
   (tersedia di dalam `sagara-app.zip`, atau di repositori pada
   `database/schema/mysql-initial.sql`).
8. Pastikan character set `utf8mb4`, lalu klik **Import/Go**.

File SQL tersebut membuat seluruh tabel aplikasi dan tabel framework Laravel
(`sessions`, `cache`, `jobs`, `login_attempts`, dan sebagainya). Baris pada
tabel `migrations` juga sudah diisi agar `php artisan migrate` di masa depan
hanya menjalankan migration baru.

### Akun admin pertama (tanpa SSH)

Seeder demo tidak boleh dijalankan saat `APP_ENV=production`, jadi gunakan blok
opsional di bagian bawah `mysql-initial.sql`. Buka file itu, hapus tanda
komentar pada blok `INSERT INTO users`, lalu impor ulang melalui tab **SQL**.
Kredensial awalnya:

```text
Email : admin@sagara.co.id
Sandi : Admin#2026
```

**Segera ganti sandi setelah login pertama.** Hash pada file SQL memakai bcrypt
dan tetap dapat diverifikasi walaupun `HASH_DRIVER=argon2id`, karena Laravel
mendeteksi algoritma dari nilai hash.

## 2. Buat paket zip di komputer lokal

Jalankan dari root repositori.

Windows PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/package-shared-hosting.ps1
```

Linux, macOS, atau Git Bash:

```bash
./scripts/package-shared-hosting.sh
```

Skrip akan:

1. menjalankan `npm run build`,
2. menjalankan `composer install --no-dev --optimize-autoloader`,
3. membuat `dist-hosting/sagara-app.zip` dan
   `dist-hosting/sagara-public_html.zip`.

Setelah selesai, kembalikan dependency pengembangan lokal dengan:

```powershell
composer install
```

Opsi nama folder aplikasi:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/package-shared-hosting.ps1 -AppFolderName sagara-denim
```

```bash
./scripts/package-shared-hosting.sh --app-folder sagara-denim
```

Nama folder tersebut dipakai oleh `public_html/index.php` untuk menunjuk ke
`../<nama-folder>/vendor/autoload.php` dan `../<nama-folder>/bootstrap/app.php`.

## 3. Upload dan ekstrak

### Struktur tujuan yang disarankan

```text
/home/<user>/
├── sagara-app/          <- isi sagara-app.zip
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   ├── vendor/
│   ├── artisan
│   ├── composer.json
│   ├── composer.lock
│   └── .env.example
└── public_html/         <- isi sagara-public_html.zip
    ├── build/
    ├── .htaccess
    ├── favicon.ico
    ├── favicon.svg
    ├── index.php
    └── robots.txt
```

### Langkah upload

1. Buka **cPanel > File Manager**.
2. Aktifkan **Settings > Show Hidden Files (dotfiles)** agar `.env`,
   `.htaccess`, dan `.env.example` terlihat.
3. Upload `sagara-app.zip` ke `/home/<user>/`.
4. Klik kanan zip tersebut, pilih **Extract**, lalu isi path tujuan
   `/home/<user>/sagara-app`.
5. Upload `sagara-public_html.zip` ke `/home/<user>/public_html` (atau ke
   document root domain yang dipakai), lalu **Extract** di folder tersebut.
6. Hapus kedua file zip dari server setelah ekstraksi berhasil.
7. Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh PHP. Pada
   cPanel yang menjalankan PHP sebagai user akun, permission `755` biasanya
   cukup; jika perlu gunakan `775`. Jangan memakai `777`.

Jika folder `sagara-app` tidak berada tepat di samping `public_html`, sesuaikan
path pada `public_html/index.php`. Contoh:

```php
require __DIR__.'/../../sagara-app/vendor/autoload.php';
$app = require_once __DIR__.'/../../sagara-app/bootstrap/app.php';
```

### Subdomain atau addon domain

- **Domain utama:** document root umumnya `/home/<user>/public_html`. Ekstrak
  `sagara-public_html.zip` di sana dan `sagara-app.zip` ke
  `/home/<user>/sagara-app`.
- **Addon domain/subdomain:** cPanel biasanya memakai document root seperti
  `/home/<user>/namadomain.com` atau
  `/home/<user>/public_html/sub.namadomain.com`. Letakkan folder aplikasi
  sebagai **sibling** document root, misalnya `/home/<user>/sagara-app`, agar
  path default `../sagara-app` tetap berlaku. Jika struktur hosting memaksa
  folder aplikasi lebih dalam, edit kedua path di `index.php` dan sesuaikan
  juga parameter `-AppFolderName` saat packaging.
- Jangan mengarahkan document root ke folder `sagara-app/public`, karena pada
  paket ini isi `public/` sudah dipindahkan ke document root cPanel dan
  `index.php` sudah memakai `$app->usePublicPath(__DIR__)`.

## 4. Konfigurasi `.env` produksi

1. Di File Manager, buka `/home/<user>/sagara-app`.
2. Salin `.env.example` menjadi `.env` (gunakan **Copy**, lalu rename).
3. Edit `.env` dan isi nilai berikut:

```dotenv
APP_NAME="Sagara Denim"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GANTI_DENGAN_HASIL_KEY_GENERATE
APP_URL=https://namadomain.com
APP_TIMEZONE=Asia/Jakarta

APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=namauser_sagara_denim
DB_USERNAME=namauser_sagara_app
DB_PASSWORD=sandi_database_yang_kuat
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=sync
HASH_DRIVER=bcrypt

LOG_CHANNEL=stack
LOG_LEVEL=warning
```

Catatan:

- **APP_KEY wajib dibuat baru di lokal**, jangan memakai key contoh atau key
  pengembangan. Dari root repositori lokal:

  ```bash
  php artisan key:generate --show
  ```

  Salin seluruh nilai `base64:...` ke `.env` server. Jika punya akses
  Terminal/cPanel, `php artisan key:generate` juga bisa dijalankan langsung di
  server, tetapi jangan menimpa `.env` yang sudah berisi konfigurasi produksi.
- Gunakan `HASH_DRIVER=bcrypt` untuk kompatibilitas maksimal di shared hosting.
  `argon2id` boleh dipakai bila ekstensi Argon2 tersedia; hash admin bcrypt pada
  SQL tetap dapat diverifikasi.
- `SESSION_SECURE_COOKIE=true` hanya untuk HTTPS. Jika situs diakses lewat HTTP,
  cookie sesi tidak akan dikirim; aktifkan SSL/HTTPS di cPanel terlebih dahulu.
- `QUEUE_CONNECTION=sync` berarti tidak ada worker permanen. Jangan mengubah ke
  Redis/database queue tanpa menyediakan worker.
- Jangan mengatur `APP_DEBUG=true` di produksi.
- Batasi permission `.env` menjadi `600` bila File Manager mendukung.

## 5. Cron Job pembersihan

Laravel scheduler membersihkan sesi, cache, cache lock, token reset sandi, dan
percobaan login yang sudah kedaluwarsa setiap hari pukul 03:00 WIB.

1. Buka **cPanel > Cron Jobs**.
2. Tambahkan cron baru dengan jadwal **Every Minute** (`* * * * *`).
3. Isi command dengan path PHP dan artisan yang sesuai. Contoh paling umum:

   ```bash
   /usr/local/bin/php /home/<user>/sagara-app/artisan schedule:run >> /home/<user>/sagara-app/storage/logs/scheduler.log 2>&1
   ```

4. Jika `/usr/local/bin/php` bukan PHP 8.2, cek path yang benar melalui
   **Select PHP Version** atau tanyakan ke penyedia hosting. Pada EasyApache
   sering tersedia path seperti:

   ```bash
   /opt/cpanel/ea-php82/root/usr/bin/php
   ```

5. Pastikan cron berjalan sebagai user akun, bukan root, dan folder
   `storage/logs` dapat ditulis.
6. Setelah beberapa menit, periksa `storage/logs/scheduler.log`. File kosong
   atau hanya berisi output normal berarti cron berjalan.

## 6. Verifikasi kesehatan dan login awal

1. Buka `https://namadomain.com/up`. Endpoint health Laravel harus merespons
   **200 OK**.
2. Buka `https://namadomain.com/login`.
3. Masuk dengan akun admin pertama. Jika memakai blok SQL opsional:
   `admin@sagara.co.id` / `Admin#2026`.
4. Segera ganti sandi melalui menu pengguna, lalu periksa:
   - dashboard `/`,
   - antrean produksi `/antrean-produksi`,
   - daftar perintah produksi `/perintah-produksi`,
   - bahan `/bahan`,
   - laporan `/laporan` dan unduhan CSV `/laporan/export`,
   - data master `/pelanggan`, `/produk`, `/pengguna` (admin).
5. Buka salah satu halaman lalu cek **Developer Tools > Console**: tidak boleh
   ada error 404 untuk `build/manifest.json`, font Plus Jakarta Sans, atau ikon
   SVG. Jika ada, pastikan isi `public_html/build/` lengkap dan document root
   benar.
6. Cek **Network** saat login: cookie sesi harus `HttpOnly`, `Secure`, dan
   `SameSite=Lax`.

## 7. Troubleshooting singkat

| Gejala | Penyebab umum | Tindakan |
| --- | --- | --- |
| `500 Server Error` setelah upload | `.env` belum ada, `APP_KEY` kosong, atau permission `storage/` salah | Buat `.env` dari `.env.example`, isi `APP_KEY`, set permission folder storage |
| Halaman putih/`Vite manifest not found` | `public_html/build/manifest.json` tidak ada atau `usePublicPath` tidak aktif | Ekstrak ulang `sagara-public_html.zip`, pastikan `index.php` memanggil `$app->usePublicPath(__DIR__)` |
| Font/ikon terblokir di Console | CSP produksi menolak aset | Pastikan build terbaru dipakai; CSP sudah mengizinkan `font-src 'self' data:` dan `img-src 'self' data: blob:` |
| Login berhasil tetapi langsung logout | `SESSION_SECURE_COOKIE=true` diakses lewat HTTP, atau domain `APP_URL` salah | Aktifkan HTTPS atau sesuaikan cookie/`APP_URL` |
| `SQLSTATE[HY000] [1045] Access denied` | Kredensial database salah atau user belum ditambahkan ke database | Periksa `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan privilege user |
| `The used table type doesn't support FULLTEXT` atau error SQL saat impor | Database bukan MySQL/MariaDB atau versi terlalu lama | Gunakan MySQL 8.0+ atau MariaDB 10.6+ |
| Cron tidak berjalan | Path PHP salah atau cron belum disimpan | Jalankan perintah secara manual lewat Terminal bila tersedia, periksa log cron |
| Perubahan tampilan tidak muncul | Cache config/route/view lama | Hapus isi `bootstrap/cache/` dan `storage/framework/views/` lewat File Manager, lalu muat ulang |

## 8. Update aplikasi berikutnya

1. Buat zip baru dengan skrip packaging.
2. Backup database dan folder `.env` terlebih dahulu.
3. Upload dan ekstrak `sagara-app.zip` menimpa folder lama, lalu ekstrak
   `sagara-public_html.zip` menimpa document root.
4. Jika ada migration baru, jalankan `php artisan migrate --force` melalui
   Terminal cPanel. Untuk update tanpa SSH, impor file SQL migration baru lewat
   phpMyAdmin.
5. Hapus cache config/route/view di `bootstrap/cache/` dan
   `storage/framework/views/` jika diperlukan.
6. Verifikasi `/up` dan login.
