# SIM Kepegawaian & Aset

[![CI](https://github.com/Ruinycore/sim-kepegawaian-aset/actions/workflows/ci.yml/badge.svg)](https://github.com/Ruinycore/sim-kepegawaian-aset/actions/workflows/ci.yml)

Sistem Informasi Manajemen Kepegawaian dan Barang Milik Negara (BMN) untuk instansi pemerintah Indonesia. Seluruh antarmuka Bahasa Indonesia formal, desain institusional biru tua `#1e3a5f` + aksen teal, font Inter.

## Fitur

- **Kepegawaian**: data pegawai (pencarian, 7 filter gabungan, urut per kolom, 25/halaman, penanda pensiun ≤12 bulan), detail 6 tab (Biodata, Kepegawaian, Pendidikan, Dokumen + verifikasi, Riwayat Mutasi, Riwayat Cuti), form wizard 3 langkah dengan pratinjau foto, pohon unit kerja, jabatan + kuota formasi, impor Excel dengan pratinjau validasi per baris, ekspor Excel.
- **Aset/BMN**: daftar mode tabel/kartu, 8 filter, ringkasan nilai, detail + QR `kode_aset` + label cetak 5×3 cm, kartu nilai aset (penyusutan garis lurus bcmath), peminjaman beralur persetujuan, pemeliharaan daftar + kalender + rekap biaya per unit/kategori.
- **Alur kerja**: mutasi & cuti berjenjang (Draft → Diajukan → Pimpinan Unit/Atasan → Admin Kepegawaian), validasi kuota cuti 12 hari, tumpang tindih, batas melahirkan/sakit, Kotak Persetujuan terpusat + notifikasi dalam aplikasi.
- **Dashboard & laporan**: 4 KPI, panel Perlu Perhatian, 10 grafik Chart.js dengan kesimpulan otomatis, pembuat laporan (sumber/kolom/grup/agregasi/filter, pivot + grafik, ekspor Excel/CSV/PDF berkop), 6 laporan siap pakai (DUK, rekap unit×golongan, nominatif pensiun, KIB, penyusutan tahunan, rekap cuti).
- **Keamanan**: 6 peran dengan pembatasan data per unit di level kueri, Policy/Gate/Observer manual (**tanpa Spatie**), masking NIK/NPWP/rekening, log audit lengkap (termasuk Lihat Detail/Ekspor/Setujui/Tolak/Masuk/Keluar), manajemen pengguna, penghapusan lunak + halaman pemulihan, pencarian global, Profil Saya.
- **API**: Sanctum (`POST /api/login`, `GET /api/pegawai`, `GET /api/aset`) menghormati pembatasan peran yang sama.

Dokumentasi teknis lengkap (skema, aturan bisnis, matriks hak akses, alur persetujuan, rumus): [DOKUMENTASI_TEKNIS.md](DOKUMENTASI_TEKNIS.md). Pengukuran kueri: [OPTIMASI.md](OPTIMASI.md).

## Stack

Laravel 13 · PHP 8.3 · MySQL 8 · Tailwind CSS (Vite) · Alpine.js · Chart.js · Sanctum · maatwebsite/excel · barryvdh/laravel-dompdf · simplesoftwareio/simple-qrcode. Dev: Debugbar, Pest, Pint. Zona waktu `Asia/Jakarta`, locale `id`.

## Menjalankan

```bash
composer install
npm install && npm run build
cp .env.example .env   # sesuaikan DB_* ke MySQL Anda
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Seeder deterministik: 5 unit kerja bertingkat, 10 jabatan, 20 pegawai, 8 kategori aset, 40 aset, contoh dokumen/peminjaman/pemeliharaan/mutasi/cuti.

## Akun Contoh

Kata sandi semua akun: `password` — **wajib diganti sebelum dipakai sungguhan**.

| Email | Peran |
|---|---|
| superadmin@sim.test | Superadmin |
| admin.kepegawaian@sim.test | Admin Kepegawaian |
| admin.aset@sim.test | Admin Aset |
| pimpinan@sim.test | Pimpinan Unit |
| operator@sim.test | Operator |
| pegawai@sim.test | Pegawai |

## Tes

```bash
php artisan test   # 22 tes, 124 asersi (SQLite in-memory; aplikasi berjalan di MySQL)
```
