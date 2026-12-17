# Security Policy

## Versi yang didukung

Perbaikan keamanan diterapkan pada commit terbaru di branch `main`. Rilis lama
tidak dijamin menerima backport.

## Melaporkan kerentanan

Jangan membuka issue publik, diskusi, atau pull request untuk kerentanan yang
belum diperbaiki.

Gunakan **GitHub private vulnerability reporting** pada tab **Security** di
repositori ini. Jika tombol tersebut belum aktif, hubungi pemilik repositori
melalui profil GitHub-nya. Jangan mengirim detail kerentanan melalui issue
publik.

## Cakupan

Laporan yang relevan mencakup, antara lain:

- autentikasi, manajemen sesi, dan otorisasi peran;
- kebocoran data melalui halaman, endpoint opsi, laporan, atau export CSV;
- injeksi SQL, cross-site scripting, dan cross-site request forgery;
- kelemahan konfigurasi cookie, header keamanan, atau CSP;
- kebocoran secret, `.env`, atau kredensial database;
- dependency dengan kerentanan yang berdampak pada aplikasi;
- konfigurasi deployment shared hosting yang melemahkan batas keamanan.

## Kontrol keamanan saat ini

### Aplikasi

- Kata sandi disimpan sebagai hash `bcrypt` atau `argon2id` melalui Laravel
  Hasher. Sandi tidak pernah disimpan dalam bentuk teks biasa.
- Autentikasi memakai session guard Laravel dengan cookie `httpOnly`,
  `SameSite=Lax`, regenerasi session setelah login, dan proteksi CSRF pada
  seluruh request yang mengubah state.
- Otorisasi diperiksa di server melalui middleware peran dan policy per aksi.
  Menyembunyikan tombol di frontend bukan satu-satunya kontrol.
- Rate limit login dibatasi per email dan per IP. Kunci disimpan sebagai hash,
  bukan email/IP mentah, dan blokir sementara dicatat di tabel
  `login_attempts`.
- Seluruh query memakai query builder/Eloquent dengan binding parameter.
- Primary key tabel domain memakai UUID sehingga ID tidak mudah ditebak.
- Endpoint JSON dibatasi pada `/options/*` dan `/laporan/export`; keduanya
  memerlukan autentikasi dan otorisasi peran.
- Header keamanan diterapkan middleware `SecurityHeaders`: `nosniff`,
  `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, HSTS di
  produksi, serta CSP ketat. CSP dokumen mengizinkan font lokal dan gambar
  `data:`/`blob:` untuk ikon SVG tanpa membuka script eksternal.
- `/up` hanya memeriksa kesehatan aplikasi dan tidak mengekspos data sensitif.

### Deployment shared hosting

- HTTPS wajib aktif; gunakan `SESSION_SECURE_COOKIE=true` di produksi.
- `APP_DEBUG=false` dan `APP_ENV=production` wajib di server.
- `.env` tidak pernah disertakan dalam paket zip dan tidak boleh di-commit.
- Paket `sagara-app.zip` mengecualikan `node_modules/`, `.git/`, `.env`,
  `tests/`, dan `public/`.
- Seeder demo menolak berjalan saat `APP_ENV=production`. Akun admin awal
  dibuat lewat SQL opsional dan sandinya wajib diganti setelah login pertama.
- Permission `storage/` dan `bootstrap/cache/` harus dapat ditulis PHP, tetapi
  jangan memakai `777`.
- Backup database dan `.env` dilakukan sebelum setiap update aplikasi.
- Cron `schedule:run` membersihkan sesi, cache, token reset sandi, dan
  percobaan login yang kedaluwarsa.

### Dependency

Jalankan `composer audit` dan `npm audit` secara berkala. Dependabot memantau
dependency npm, Composer, dan GitHub Actions melalui
`.github/dependabot.yml`.
