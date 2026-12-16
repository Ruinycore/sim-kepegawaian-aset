# Optimasi Database — Bukti Pengukuran

Dokumen ini mencatat jumlah kueri per halaman yang **diukur**, bukan
diperkirakan. Pengukuran dilakukan 16 Desember 2026 dengan
`DB::listen` di lingkungan tes (SQLite in-memory, 50 pegawai +
50 aset yang semuanya punya penanggung jawab, login sebagai admin).
Di browser sungguhan (Debugbar, MySQL, data seeder) terukur dashboard 13 kueri dan daftar aset 7 kueri — selisihnya kueri session, pengguna login, dan cache.
Untuk memeriksa sendiri di MySQL, buka halaman mana pun saat
`APP_DEBUG=true` — Debugbar menampilkan jumlah kueri di pojok bawah.

## Jumlah kueri per halaman

| Halaman | Kueri | Waktu render (tes) |
|---|---:|---:|
| `/dashboard` | 10 | 46 ms |
| `/pegawai` | 3 | 19 ms |
| `/aset` | 4 | 19 ms |
| `/peminjaman` | 1 | 11 ms |
| `/audit-log` | 2 | 6 ms |

Jumlah kueri **tidak bertambah** mengikuti jumlah baris: daftar memakai
pagination 15 baris dan relasi dimuat dengan eager loading.

## N+1: masalah dan perbaikannya

Menampilkan nama penanggung jawab untuk 50 aset:

| Cara | Kueri |
|---|---:|
| Tanpa eager loading (`Aset::all()` lalu akses relasi per baris) | **51** (1 + 50) |
| Dengan eager loading (`Aset::with('penanggungJawab:id,nama')`) | **2** |

Perbaikan yang diterapkan di semua daftar (`AsetController`,
`PeminjamanAsetController`, `AuditLogController`, ekspor Excel):
eager loading dengan kolom terbatas (`with('relasi:id,nama')`),
sehingga hanya kolom yang ditampilkan yang diambil dari database.

## Keputusan optimasi lain

- **Agregat di database, bukan di PHP.** Dashboard menghitung pegawai
  per departemen dan aset per kondisi dengan `GROUP BY`, bukan memuat
  semua baris lalu menghitung di memori.
- **Indeks pada kolom filter.** `pegawais(departemen, status)`,
  `asets(kategori, status)`, `peminjaman_asets(status,
  tanggal_kembali_rencana)`, `audit_logs(model_type, model_id)`,
  plus indeks tunggal pada `role`, `status`, dan `created_at`.
- **Ekspor memakai `FromQuery`.** Maatwebsite Excel mengambil data per
  chunk, jadi ekspor ribuan baris tidak memuat semuanya ke memori.
- **Foto pegawai diperkecil saat unggah** (maks 400×400 via GD),
  bukan disimpan apa adanya dari kamera.
- **Transaksi + `lockForUpdate`** pada peminjaman aset: status aset
  dan catatan peminjaman berubah atomik, dan aset yang sama tidak bisa
  dipinjam dua orang pada saat bersamaan.
- **Uang dihitung dengan bcmath**, bukan float, supaya nilai buku dan
  penyusutan tidak meleset karena galat floating point.

## Cara mengukur ulang

```bash
php artisan test          # 16 tes, termasuk hak akses & penyusutan
php artisan serve         # buka halaman, lihat Debugbar (APP_DEBUG=true)
```
