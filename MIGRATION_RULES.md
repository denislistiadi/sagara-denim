# Aturan Migrasi Sagara Denim

- **Branch kerja:** `refactor/laravel-vue-monolith`
- **Target:** monolith **Laravel + Inertia.js v2 + Vue 3 (TypeScript) + MySQL** di folder `monolith/`
- **Sumber kebenaran:** `backend/` (FastAPI + PostgreSQL) dan `frontend/` (Next.js + React)

> Dokumen ini adalah kontrak kerja yang wajib dipatuhi selama migrasi. Jika ada
> konflik antara dokumen ini dengan asumsi implementasi, aturan di dokumen ini
> yang menang.

## 1. Target Deployment: Shared Hosting cPanel

Deployment akhir harus dapat dilakukan di shared hosting cPanel melalui
**File Manager**, tanpa Node.js, Docker, atau Redis di server.

| Komponen | Aturan wajib |
| --- | --- |
| PHP | 8.2 atau lebih baru |
| Database | MySQL / MariaDB |
| Session | `SESSION_DRIVER=database` |
| Cache | `CACHE_STORE=database` |
| Queue | `QUEUE_CONNECTION=sync` |
| Timezone | `Asia/Jakarta` (WIB) |
| Aset frontend | Build lokal `npm run build` ke `monolith/public/build` |
| Document root | `monolith/public` |
| Proses background | Tidak ada worker; seluruh job queue berjalan langsung (sync) |

Konfigurasi produksi minimal:

```dotenv
APP_ENV=production
APP_TIMEZONE=Asia/Jakarta
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
DB_CONNECTION=mysql
```

Ketentuan tambahan:

- `config/app.php` wajib menetapkan `'timezone' => 'Asia/Jakarta'`. Batas hari
  pada dashboard, laporan, dan filter tanggal harus memakai WIB, bukan timezone
  server.
- Migration wajib menyediakan tabel `sessions` dan `cache`; jangan mengandalkan
  file session atau cache berbasis file di shared hosting.
- Vite hanya dijalankan di mesin lokal. Server produksi hanya menerima hasil
  build statis di `monolith/public/build`; tidak ada `npm`, `node`, atau Vite
  dev server di server.
- Jangan menambahkan dependensi runtime yang membutuhkan Redis, Docker, worker
  permanen, atau Node.js di server.

## 2. Prinsip Paritas Fitur dan Desain (100% Sama)

### 2.1 `backend/` dan `frontend/` adalah source of truth

- Folder `backend/` dan `frontend/` **tidak boleh diubah atau dihapus** sampai
  tahap cutover akhir.
- Seluruh pekerjaan migrasi dilakukan di dalam folder `monolith/`.
- Jika perilaku monolith berbeda dari source, perbaiki monolith. Jangan mengubah
  source agar cocok dengan monolith.
- Jangan menghapus, menyederhanakan, atau mengganti alur bisnis yang sudah ada
  tanpa persetujuan eksplisit.

### 2.2 Pertahankan seluruh 15 file CSS

Seluruh file berikut wajib dipertahankan secara semantik di monolith:

```text
frontend/src/styles/tokens.css
frontend/src/styles/shell.css
frontend/src/styles/ui.css
frontend/src/styles/select.css
frontend/src/styles/datepicker.css
frontend/src/styles/overlays.css
frontend/src/styles/dashboard.css
frontend/src/styles/auth.css
frontend/src/styles/orders.css
frontend/src/styles/queue.css
frontend/src/styles/materials.css
frontend/src/styles/reports.css
frontend/src/styles/docs.css
frontend/src/styles/gallery.css
frontend/src/styles/patterns.css
```

Makna "dipertahankan secara semantik":

- Selector, custom property, token warna, spacing, tipografi, bayangan, radius,
  dan nilai visual lainnya tetap sama.
- Urutan import di `frontend/src/app/globals.css` menjadi acuan urutan cascade.
  Jangan mengubah urutan tanpa alasan yang terdokumentasi.
- Jangan mengganti tampilan dengan styling generik, reset global baru, atau
  komponen UI pihak ketiga yang mengubah hasil visual.
- Tailwind hanya boleh menjadi pelengkap. File CSS sumber tetap menjadi dasar
  tampilan, bukan digantikan oleh utility class yang ditulis ulang dari nol.

### 2.3 Ganti Radix UI dengan Reka UI

- Seluruh primitif `@radix-ui/*` diganti dengan `reka-ui`.
- Jangan mencampur Radix dan Reka UI dalam satu halaman.
- Perilaku focus trap, navigasi keyboard, portal, positioning, dan atribut ARIA
  harus setara dengan implementasi Radix sebelumnya.
- Variabel CSS `--radix-*` wajib diganti menjadi `--reka-*`:

| Radix | Reka UI |
| --- | --- |
| `--radix-select-trigger-width` | `--reka-select-trigger-width` |
| `--radix-select-content-available-height` | `--reka-select-content-available-height` |
| `--radix-select-content-transform-origin` | `--reka-select-content-transform-origin` |
| `--radix-popover-trigger-width` | `--reka-popover-trigger-width` |

Tidak boleh ada sisa dependency `@radix-ui/*` atau string `--radix-` di
`monolith/`.

### 2.4 Ikon dan font

- Seluruh ikon tetap memakai path dari `@mdi/js` dan dirender sebagai SVG.
  Jangan mengganti dengan icon font atau library ikon lain.
- Font utama tetap **Plus Jakarta Sans** dengan weight yang dipakai saat ini
  (400, 500, 600, 700, 800). Font harus tersedia melalui aset build Vite, bukan
  diganti dengan font sistem.

### 2.5 URL halaman harus persis sama

Pertahankan seluruh URL berikut, termasuk perilaku query string untuk filter,
pencarian, dan pagination:

| URL | Halaman |
| --- | --- |
| `/` | Dashboard |
| `/login` | Login |
| `/antrean-produksi` | Antrean produksi |
| `/perintah-produksi` | Daftar perintah produksi |
| `/perintah-produksi/{id}` | Detail perintah produksi |
| `/bahan` | Daftar bahan |
| `/bahan/{id}` | Detail bahan |
| `/laporan` | Laporan produksi |
| `/pelanggan` | Pelanggan |
| `/produk` | Produk |
| `/pengguna` | Pengguna |
| `/design-system` | Design system |
| `/design-system/fondasi` | Design system: fondasi |
| `/design-system/komponen` | Design system: komponen |
| `/design-system/pola` | Design system: pola |

Jangan menambahkan prefix seperti `/app`, mengubah slug, atau memindahkan
halaman ke URL lain. `/design-system/*` mencakup seluruh subhalaman di atas.

### 2.6 Perilaku dan tampilan

- Label, copy, urutan kolom, layout, spacing, warna, breakpoint responsif,
  dialog, dropdown, tooltip, dan state (loading, kosong, error, sukses) harus
  sama dengan source.
- Peran dan hak akses tetap `admin`, `operator`, dan `qc`. Perilaku login,
  logout, proteksi rute, dan pembatasan aksi harus setara.
- Perbedaan visual atau perilaku yang disengaja harus disetujui eksplisit dan
  dicatat; bukan menjadi default implementasi.

## 3. Arsitektur Laravel + Inertia.js v2 + Vue 3

### 3.1 Routing halaman, filter, pagination, dan form

- Gunakan Inertia.js v2 untuk seluruh routing halaman. Controller mengembalikan
  `Inertia::render` dengan props yang dibutuhkan halaman.
- Filter, pencarian, sorting, dan pagination memakai `router.get` dengan opsi:

  ```ts
  router.get(url, params, {
    preserveState: true,
    replace: true,
  });
  ```

- Form memakai `useForm` dari `@inertiajs/vue3`, termasuk validasi server,
  error per field, dan redirect setelah sukses.
- Jangan membuat endpoint JSON terpisah untuk data halaman, tabel, filter, atau
  form. Halaman harus tetap berjalan sebagai Inertia page.

### 3.2 Endpoint JSON hanya untuk kebutuhan khusus

Endpoint JSON dibatasi pada:

- `/options/*` untuk opsi async combobox.
- `/laporan/export` untuk streaming CSV.

Ketentuan:

- Endpoint tetap wajib memakai autentikasi, otorisasi peran, validasi, dan rate
  limit yang setara dengan source.
- Export CSV harus streaming, bukan merakit seluruh file di memori, dengan
  `Content-Type: text/csv; charset=utf-8`, `Content-Disposition: attachment`,
  dan `Cache-Control: no-store`.
- Jangan menambah endpoint JSON baru di luar kebutuhan yang disetujui.

### 3.3 Primary key UUID

- Seluruh primary key tabel domain memakai UUID dengan trait `HasUuids`.
- Foreign key yang mereferensikan tabel domain juga memakai UUID.
- Route model binding harus bekerja dengan UUID.
- Jangan memakai auto-increment untuk tabel domain.
- Tabel framework seperti `sessions`, `cache`, dan `jobs` mengikuti konvensi
  Laravel dan tidak diwajibkan memakai UUID.
- Factory dan seeder harus menghasilkan UUID yang valid.

### 3.4 Aturan bisnis dan edge case wajib diuji ulang

Seluruh logika di `backend/app/services/` wajib dipindahkan, bukan hanya
endpoint-nya:

```text
auth.py
catalog.py
dashboard.py
materials.py
production_metrics.py
production_workflow.py
rate_limit.py
stock.py
users.py
```

Aturan bisnis, validasi, transisi status, perhitungan stok, metrik, dan edge
case tidak boleh hilang. Tempatkan logika di service/action Laravel yang dapat
diuji; controller harus tetap tipis.

Setiap file test sumber wajib memiliki padanan Laravel Feature Test di
`monolith/tests/Feature/`:

| Test sumber | Fokus yang wajib tercakup |
| --- | --- |
| `test_auth.py` | Login, sesi, refresh/logout, cookie |
| `test_security.py` | Header keamanan, cookie, akses tidak sah |
| `test_rate_limit.py` | Pembatasan percobaan login dan endpoint |
| `test_users.py` | CRUD pengguna, reset sandi, nonaktivasi |
| `test_catalog.py` | Pelanggan dan produk |
| `test_master_data.py` | Data master |
| `test_materials.py` | Bahan, stok, dan mutasi |
| `test_production_orders.py` | Perintah produksi |
| `test_production_queue.py` | Antrean per tahap |
| `test_production_workflow.py` | Transisi, log, dan accounting |
| `test_metrics.py` | Metrik produksi |
| `test_dashboard.py` | KPI dan ringkasan dashboard |
| `test_reports.py` | Laporan dan export CSV |
| `test_seed.py` | Seed data |
| `test_indexes.py` | Index database |
| `test_config.py` | Konfigurasi aplikasi |
| `test_health.py` | Health check |
| `test_observability.py` | Observability |

Test tidak boleh dihapus tanpa pengganti. Jika sebuah test menguji infrastruktur
yang tidak ada di target (misalnya Prometheus), ganti dengan Feature Test yang
menguji perilaku setara dan catat alasannya.

Feature Test harus memeriksa status response, redirect, pesan validasi, kondisi
database, otorisasi peran, dan efek samping—bukan hanya status `200`.

### 3.5 Kompatibilitas MySQL

- Hindari fitur khusus PostgreSQL seperti `JSONB`, `ILIKE`, `gen_random_uuid()`,
  `RETURNING`, array, dan partial index. Gunakan padanan MySQL.
- Perhatikan perbedaan case sensitivity dan `ORDER BY`; uji pencarian dengan
  campuran huruf besar dan kecil.
- Gunakan tipe `DECIMAL` untuk kuantitas stok dan produksi; jangan memakai
  `FLOAT` untuk angka bisnis.
- Pastikan query aman terhadap `ONLY_FULL_GROUP_BY` dan strict mode MySQL.
- Pertahankan foreign key, unique constraint, dan index yang menjadi bagian
  dari aturan bisnis.
- Semua perhitungan tanggal dan batas periode laporan memakai WIB.

### 3.6 Autentikasi dan keamanan

- Gunakan session guard Laravel dengan cookie `httpOnly`, CSRF protection, dan
  regenerasi session setelah login.
- Otorisasi peran memakai Gate/Policy; jangan hanya menyembunyikan tombol di
  frontend.
- Rate limit login dan endpoint sensitif harus dipertahankan.
- Jangan menyimpan token sesi di `localStorage` atau mengekspos data lintas
  peran.

## 4. Gate Verifikasi Setiap Tahap

Sebelum sebuah tahap dinyatakan selesai, jalankan ketiga perintah berikut dari
dalam folder `monolith/`:

```bash
php artisan test
npx vue-tsc --noEmit
npm run build
```

Ketentuan gate:

- Ketiganya wajib exit code `0` dan tidak menghasilkan error.
- Jika salah satu gagal, tahap belum selesai. Jangan commit, jangan menandai
  tugas selesai, dan jangan melakukan cutover sebelum semuanya hijau.
- Gate berlaku di setiap tahap migrasi, bukan hanya di akhir.
- Jalankan `php artisan route:list` untuk mengaudit bahwa seluruh URL di bagian
  2.5 terdaftar dengan benar.

Pemeriksaan tambahan sebelum handoff:

- [ ] 15 file CSS source sudah dipindahkan dan tidak diganti styling generik.
- [ ] Tidak ada `@radix-ui/*` atau `--radix-` di `monolith/`.
- [ ] Seluruh ikon memakai `@mdi/js`; font tetap Plus Jakarta Sans.
- [ ] Seluruh URL halaman dan query string tetap kompatibel.
- [ ] Seluruh model domain memakai `HasUuids`.
- [ ] Seluruh test sumber sudah dipetakan ke Feature Test Laravel.
- [ ] `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`, dan timezone sudah
      sesuai target cPanel.
- [ ] `monolith/public/build` dihasilkan oleh `npm run build` lokal.
- [ ] `backend/` dan `frontend/` tidak berubah sampai cutover akhir.

## 5. Larangan Singkat

- Jangan mengubah atau menghapus `backend/` dan `frontend/` sebelum cutover.
- Jangan membutuhkan Node.js, Docker, Redis, atau worker permanen di server.
- Jangan mengganti tampilan dengan styling generik.
- Jangan mempertahankan Radix atau mencampurnya dengan Reka UI.
- Jangan mengubah URL halaman yang sudah ditetapkan.
- Jangan membuat endpoint JSON untuk kebutuhan halaman biasa.
- Jangan memakai auto-increment untuk primary key tabel domain.
- Jangan melewati gate `php artisan test`, `npx vue-tsc --noEmit`, dan
  `npm run build`.
