# Optimasi & Pengukuran Kueri

Diukur 16 Desember 2026 di VM pengembangan (1,5 CPU), login Superadmin, data seeder
(20 pegawai, 40 aset), satu proses per halaman, `DB::listen` menghitung kueri SQL nyata
termasuk layout (badge Kotak Persetujuan + notifikasi):

| Halaman | Kueri | Waktu |
|---|---:|---:|
| /dashboard (4 KPI, 5 panel peringatan, 10 grafik) | 41 | ±146 ms |
| /pegawai | 19 | ±90 ms |
| /aset | 21 | ±88 ms |
| /persetujuan | 22 | ±74 ms |
| /laporan | 17 | ±79 ms |
| /audit-log | 17 | ±84 ms |

## Keputusan optimasi

- **Eager loading** relasi daftar (unit kerja, jabatan, kategori, penanggung jawab) — menghindari N+1.
- **Agregat di database** untuk KPI, ringkasan aset, rekap biaya, komposisi golongan/pendidikan/kondisi (`selectRaw` + `groupBy`), bukan memuat semua baris ke PHP.
- **Tren 12 bulan satu kueri**: tanggal TMT CPNS/biaya pemeliharaan diambil sekali lalu dikelompokkan per bulan di PHP (portabel MySQL/SQLite), menggantikan 24 kueri per bulan. Dashboard turun 71 → 41 kueri setelah ini + memo badge persetujuan.
- **Memo per permintaan** untuk jumlah Kotak Persetujuan (dipanggil layout dan dashboard).
- **Indeks** pada kolom filter: status/golongan pegawai, tanggal pensiun, kondisi/status aset, (unit,status), (kategori,kondisi), (status,tanggal rencana kembali) peminjaman, waktu log audit.
- **Pagination 25** di semua daftar besar; ekspor memakai kueri tersaring yang sama dengan tampilan.
- Nilai buku tersimpan di kolom `nilai_buku` (dihitung ulang saat aset disimpan) sehingga ringkasan total memakai `sum()` database; perhitungan bcmath hanya per aset pada halaman detail/ekspor.
