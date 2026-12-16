# SIM Kepegawaian & Aset — konvensi proyek

Aplikasi portofolio untuk loker yang mensyaratkan MySQL dan pemahaman
keamanan + pengelolaan hak akses. Keputusan arsitektur di bawah ini
sengaja dipilih dan merupakan bahan jawaban wawancara — jangan diubah
tanpa alasan kuat.

## Stack

- Laravel 13, PHP 8.3, MySQL 8 (database `sim_kepegawaian`, utf8mb4)
- Blade + Tailwind (Vite), Alpine.js, Chart.js
- Paket: Sanctum (API), maatwebsite/excel (impor/ekspor),
  barryvdh/laravel-dompdf (cetak laporan), simple-qrcode (label aset)
- Dev: barryvdh/laravel-debugbar, Pest, Laravel Pint

## Aturan yang tidak boleh dilanggar

1. **Tanpa spatie/laravel-permission dan spatie/laravel-activitylog.**
   Hak akses ditulis sendiri dengan Policy + Gate; audit log ditulis
   sendiri dengan Model Observer. Inilah bagian yang dinilai loker.
2. `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id` — timestamp UTC membuat
   perhitungan masa kerja/tanggal pensiun bisa meleset satu hari.
3. Kata sandi database hanya ada di `.env` (tidak di-commit, tidak di chat).
4. Setiap fitur harus bisa dibangun ulang dari nol:
   `php artisan migrate:fresh --seed` harus selalu berhasil, karena
   VM bisa diganti dan data MySQL di luar workspace bisa hilang.
5. Cek jumlah kueri per halaman lewat Debugbar; catat temuan optimasi
   (N+1, indeks, eager loading) di `OPTIMASI.md` sebagai bukti.

## Lingkungan (VM Muse, terverifikasi 16 Des 2026)

- Ubuntu 24.04, akses root, systemd, Node v24, Git, unzip, ~120 GB kosong
- PHP 8.3 adalah bawaan Ubuntu 24.04 — PPA ondrej TIDAK diperlukan
- `~/workspace` persisten; direktori sistem (`/usr`, `/var/lib/mysql`)
  bisa hilang saat VM diganti → jalankan `setup.sh` untuk memulihkan
- Akun GitHub pemilik pernah suspended (23 Nov 2026) — jangan asumsikan
  `git push` ke GitHub bisa; siapkan zip/remote alternatif

## Verifikasi

```bash
php -v && composer -V && node -v && mysql --version
php -m | grep -E 'pdo_mysql|mbstring|gd|zip|bcmath|intl|fileinfo|exif'
php artisan migrate
php artisan test
```

## Catatan versi (16 Des 2026)

- Skeleton terbaru saat proyek dibuat adalah Laravel 13.47 (bukan 12);
  semua paket di daftar terbukti kompatibel.
- `laravel/pao` (paket dev bawaan skeleton) dihapus karena konflik
  dengan Pest 4.
- Tes Pest berjalan di SQLite in-memory (standar Laravel, cepat);
  aplikasi berjalan di MySQL 8. Skema diverifikasi di MySQL lewat
  `php artisan migrate:fresh --seed`.

## Spesifikasi instansi pemerintah (Prompt 1–6, 16 Des 2026)

Aplikasi dirombak mengikuti spesifikasi 11 entitas + 6 peran untuk instansi
pemerintah/BMN. Sumber kebenaran implementasi: `DOKUMENTASI_TEKNIS.md`
(skema, matriks hak akses, alur persetujuan, rumus). Aturan penting:

- Pembatasan data per unit di level kueri (`scopeTerlihatOleh`) + Policy;
  Pegawai biasa tidak mendapat akses berbasis unit (hanya data dirinya).
- Enum disimpan sebagai label Bahasa Indonesia persis.
- Penghapusan selalu lunak (`deleted_at` = dihapus_pada), pemulihan oleh Superadmin.
- Penyusutan garis lurus bcmath sesuai rumus spesifikasi; nilai buku disimpan
  ulang setiap aset disimpan. Seeder: pegawai & aset dibuat DENGAN event model
  agar perhitungan otomatis terisi.
