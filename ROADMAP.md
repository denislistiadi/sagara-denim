# Roadmap Sagara Denim

Dokumen ini merangkum status aplikasi setelah migrasi ke monolith Laravel +
Inertia.js + Vue 3 dan target berikutnya untuk deployment shared hosting cPanel.

## Status saat ini

- Monolith Laravel 12 + Inertia.js v2 + Vue 3 (TypeScript) menjadi satu-satunya
  stack aplikasi di repositori.
- Seluruh rute halaman, aksi tulis, endpoint opsi, export CSV, dan hak akses
  tiga peran (`admin`, `operator`, `qc`) sudah dipindahkan.
- Session, cache, queue, timezone, dan rate limit login sudah disesuaikan
  dengan shared hosting cPanel tanpa Node.js, Docker, Redis, atau worker.
- Build aset dilakukan lokal dengan Vite; server hanya menerima file statis di
  `public/build`.
- Tersedia skrip packaging Windows dan Linux/macOS/Git Bash serta skema SQL
  awal untuk phpMyAdmin.
- CI menjalankan Pint, PHPUnit, `vue-tsc`, dan build Vite.

## Prioritas berikutnya

| Prioritas | Area | Langkah berikutnya | Alasan |
| --- | --- | --- | --- |
| P0 | Backup produksi | Jadwalkan backup database harian dari cPanel dan uji restore ke database staging | Backup lokal saja tidak melindungi dari kehilangan akun hosting |
| P0 | Update tanpa SSH | Sediakan file SQL migration per rilis untuk pengguna phpMyAdmin | Tidak semua paket shared hosting menyediakan Terminal |
| P1 | Aksesibilitas | Audit keyboard, fokus dialog, label, dan kontras | Aplikasi internal tetap harus dapat dipakai semua operator |
| P1 | Performa | Pantau ukuran tabel `sessions`, `cache`, dan `production_logs`; tinjau index query laporan | Volume data bertambah seiring waktu |
| P1 | Audit trail | Perluas jejak audit ke perubahan data master dan pengguna | Status order dan mutasi stok sudah tercatat |
| P1 | Drill pemulihan | Latihan restore database dan rollback folder aplikasi terjadwal | Prosedur yang tidak dilatih tidak dapat diandalkan saat insiden |
| P2 | Notifikasi | Peringatan deadline dan stok kritis melalui kanal internal | Mengurangi pemantauan manual harian |
| P2 | Laporan | Export terjadwal atau format selain CSV bila kebutuhan muncul | CSV sudah memenuhi kebutuhan saat ini |

## Kriteria rilis produksi

1. `php artisan test --compact`, `./vendor/bin/pint --test`,
   `npx vue-tsc --noEmit`, dan `npm run build` lulus pada commit yang dirilis.
2. Database produksi sudah diimpor dari `database/schema/mysql-initial.sql`
   atau migration terbaru, dan backup sebelum deploy tersedia.
3. `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` baru, HTTPS aktif, dan
   `SESSION_SECURE_COOKIE=true`.
4. Seeder demo tidak dijalankan; sandi admin awal sudah diganti.
5. Cron `schedule:run` aktif dan `/up` merespons 200.
6. Folder `storage/` dan `bootstrap/cache/` dapat ditulis tanpa permission
   `777`.
7. Paket `sagara-app.zip` dan `sagara-public_html.zip` diverifikasi isinya
   sebelum diunggah.

## Di luar cakupan saat ini

- Aplikasi mobile native.
- Integrasi pembayaran, akuntansi, atau e-commerce.
- Perencanaan kebutuhan bahan otomatis dari resep produksi.
- Multi-tenant atau multi-cabang dengan pemisahan data.
