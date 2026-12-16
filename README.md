# SIM Kepegawaian & Aset

Sistem informasi manajemen kepegawaian dan aset perusahaan, dibangun
dengan **Laravel 13 + PHP 8.3 + MySQL 8**. Proyek portofolio yang
menekankan tiga hal: pengelolaan hak akses yang ditulis sendiri,
audit log yang ditulis sendiri, dan optimasi kueri yang terukur.

## Fitur

- **Kepegawaian** — CRUD pegawai (NIP, jabatan, departemen, status),
  pencarian + filter, foto dengan resize otomatis, masa kerja dan
  tanggal pensiun (usia 58) dihitung dari tanggal lahir/masuk,
  soft delete, ekspor Excel.
- **Aset** — CRUD aset (kode, kategori, merek, nomor seri, lokasi,
  penanggung jawab), **penyusutan garis lurus** dengan bcmath
  (penyusutan/bulan, akumulasi, nilai buku, persen masa manfaat),
  label QR untuk ditempel di aset fisik, ekspor Excel, laporan PDF.
- **Peminjaman aset** — catat pinjam/kembali dengan transaksi dan
  `lockForUpdate` (aset tidak bisa dipinjam dua orang bersamaan),
  status aset berubah otomatis, peringatan keterlambatan.
- **Dashboard** — ringkasan, grafik pegawai per departemen dan aset
  per kondisi (Chart.js), pegawai mendekati pensiun, aktivitas terakhir.
- **API** — REST API dengan token Sanctum (`POST /api/login`,
  `GET /api/pegawai`, `GET /api/aset`), tunduk pada Policy yang sama
  dengan antarmuka web.

## Keamanan & hak akses (tanpa paket permission)

Hak akses **tidak** memakai `spatie/laravel-permission`; audit log
**tidak** memakai `spatie/laravel-activitylog`. Keduanya ditulis
sendiri supaya logikanya eksplisit:

- **Policy per model** (`app/Policies`) + **Gate** untuk kemampuan
  umum (`lihat-audit-log`, `ekspor-data`, `kelola-pengguna`).
- **Audit log via Model Observer** (`app/Observers/AuditObserver`):
  setiap buat/ubah/hapus pada Pegawai, Aset, Peminjaman, dan User
  tercatat — siapa, kapan, kolom apa yang berubah (lama → baru), IP,
  user agent. Kolom sensitif (`password`, `remember_token`) tidak
  pernah ikut tercatat, dan itu dibuktikan oleh tes.
- **Login manual** dengan rate limiting per email+IP (5 percobaan),
  penolakan akun nonaktif, regenerasi session, dan tanpa registrasi
  publik (akun dibuat admin — ini sistem internal).

Matriks peran:

| Kemampuan | Admin | HRD | Manajer | Pegawai |
|---|:---:|:---:|:---:|:---:|
| Lihat daftar pegawai | ✓ | ✓ | ✓ | — |
| Tambah/ubah pegawai | ✓ | ✓ | — | — |
| Hapus pegawai | ✓ | — | — | — |
| Lihat semua aset | ✓ | ✓ | ✓ | hanya miliknya |
| Tambah/ubah aset | ✓ | — | ✓ | — |
| Hapus aset | ✓ | — | — | — |
| Kelola peminjaman | ✓ | lihat | ✓ | — |
| Ekspor Excel/PDF | ✓ | ✓ | ✓ | — |
| Lihat audit log | ✓ | — | — | — |

## Optimasi database

Jumlah kueri per halaman diukur, bukan diperkirakan — dashboard 10,
daftar pegawai 3, daftar aset 4; masalah N+1 pada 50 aset turun dari
51 kueri menjadi 2 dengan eager loading. Detail dan cara mengukur
ulang ada di [OPTIMASI.md](OPTIMASI.md).

## Menjalankan

Syarat: PHP 8.3+, Composer 2, MySQL 8, Node 20+.

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# isi DB_PASSWORD di .env, lalu:
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Buka http://127.0.0.1:8000 — akun demo hasil seeder
(kata sandi semua `password`, **ganti sebelum produksi**):

| Peran | Email |
|---|---|
| Admin | admin@sim.test |
| HRD | hrd@sim.test |
| Manajer | manajer@sim.test |
| Pegawai | pegawai@sim.test |

Di VM Muse, `bash setup.sh` menyiapkan semuanya (PHP, ekstensi,
Composer, MySQL dengan datadir persisten di workspace, database, dan
pengguna database dengan kata sandi acak yang hanya tersimpan lokal).

Penting: `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id` — tanpa zona
waktu yang benar, perhitungan masa kerja dan tanggal pensiun bisa
meleset satu hari.

## Tes

```bash
php artisan test
```

16 tes Pest (66 assertion): autentikasi dan rate limiting akun
nonaktif, matriks hak akses per peran, audit log mencatat perubahan
dan tidak membocorkan kata sandi, perhitungan penyusutan (termasuk
batas nilai residu), alur pinjam–kembali, ekspor Excel/PDF, label QR,
dan API Sanctum.

## Stack

Laravel 13 · PHP 8.3 · MySQL 8 · Blade + Tailwind CSS (Vite) ·
Alpine.js · Chart.js · Sanctum · maatwebsite/excel ·
barryvdh/laravel-dompdf · simple-qrcode · Debugbar · Pest · Pint
