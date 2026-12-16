# Dokumentasi Teknis — SIM Kepegawaian & Aset

Dokumen jembatan spesifikasi ke implementasi Laravel. Semua nama tabel/kolom di bawah adalah nama nyata di database.

## 1. Skema Database

Konvensi: primary key `id` bigint auto-increment; foreign key `<entitas>_id`; semua entitas utama memakai `created_at`, `updated_at`, dan `deleted_at` (penghapusan lunak — kolom `deleted_at` berperan sebagai `dihapus_pada`; status terhapus diturunkan darinya, tidak ada penghapusan permanen). Nilai pilihan (enum) disimpan sebagai label Bahasa Indonesia persis, misalnya `Admin Kepegawaian`, `Rusak Ringan`.

### 1.1 `unit_kerjas`
| Kolom | Tipe | Constraint | Relasi/Keterangan |
|---|---|---|---|
| kode_unit | varchar | wajib, unik | |
| nama_unit | varchar | wajib | |
| parent_unit_id | bigint | nullable | FK → unit_kerjas (hierarki) |
| tipe_unit | enum | Direktorat, Bagian, Subbagian, Seksi, UPT | |
| kepala_unit_id | bigint | nullable | FK → pegawais |
| lokasi | varchar | nullable | |
| status_aktif | boolean | default true | |

### 1.2 `jabatans`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| kode_jabatan | varchar | wajib, unik | |
| nama_jabatan | varchar | wajib | |
| jenis_jabatan | enum | Struktural, Fungsional, Pelaksana | |
| eselon | enum | I.a–IV.b, Non-Eselon | default Non-Eselon |
| tunjangan_jabatan | decimal(15,2) | default 0 | |
| kuota_formasi | int | default 0 | dibandingkan jumlah pegawai aktif |
| deskripsi_tugas | text | nullable | |

### 1.3 `pegawais`
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| nip | varchar(18) | wajib, unik | tepat 18 digit |
| nama_lengkap, gelar_depan, gelar_belakang | varchar | nama wajib | |
| nik | varchar(16) | nullable, unik | 16 digit, data sensitif |
| tempat_lahir, tanggal_lahir | varchar, date | tanggal wajib, tidak masa depan | |
| jenis_kelamin | enum | Laki-laki, Perempuan | |
| agama | enum | Islam, Kristen, Katolik, Hindu, Buddha, Khonghucu | |
| status_pernikahan | enum | Belum Kawin, Kawin, Cerai Hidup, Cerai Mati | |
| alamat, email, no_hp, foto | text/varchar | email valid bila diisi | foto di storage |
| unit_kerja_id, jabatan_id | bigint | wajib | FK → unit_kerjas, jabatans |
| status_kepegawaian | enum | PNS, PPPK, Honorer, Kontrak | terindeks |
| golongan | enum | I/a–IV/e | terindeks |
| pangkat | varchar | nullable | |
| tmt_cpns, tmt_pns, tmt_golongan | date | nullable | |
| masa_kerja_tahun, masa_kerja_bulan | int | otomatis | dari tmt_cpns |
| status_aktif | enum | Aktif, Cuti, Tugas Belajar, Pensiun, Mutasi Keluar, Nonaktif | default Aktif |
| tanggal_pensiun | date | otomatis, terindeks | lihat rumus |
| pendidikan_terakhir | enum | SD–S3 | |
| jurusan, nama_institusi, tahun_lulus | varchar/int | nullable | |
| npwp, nama_bank, nomor_rekening | varchar | nullable | npwp & rekening sensitif |

Indeks gabungan: (unit_kerja_id, status_aktif), (jabatan_id, golongan).

### 1.4 `dokumen_pegawais`
pegawai_id FK wajib (cascade), jenis_dokumen enum 13 nilai, nomor_dokumen, tanggal_terbit, tanggal_kedaluwarsa (nullable), file_dokumen, sudah_diverifikasi boolean default false, diverifikasi_oleh, tanggal_verifikasi, keterangan.

### 1.5 `kategori_asets`
kode_kategori unik wajib, nama_kategori wajib, kelompok_bmn enum (Tanah; Peralatan dan Mesin; Gedung dan Bangunan; Jalan Irigasi dan Jaringan; Aset Tetap Lainnya; Aset Tak Berwujud), umur_ekonomis_tahun int, metode_penyusutan enum (Garis Lurus, Saldo Menurun, Tanpa Penyusutan).

### 1.6 `asets`
kode_aset unik wajib, nomor_registrasi, nama_aset wajib, kategori_id FK wajib, merk, tipe_model, nomor_seri, tahun_perolehan int, tanggal_perolehan date, sumber_dana enum (APBN, APBD, Hibah, Swadaya, Lainnya), nilai_perolehan decimal(18,2) wajib, nilai_buku decimal(18,2) otomatis, kondisi enum (Baik, Rusak Ringan, Rusak Berat; default Baik), status_aset enum (Tersedia, Digunakan, Dipinjam, Dalam Perbaikan, Dihapuskan; default Tersedia), unit_kerja_id FK wajib, lokasi_detail, penanggung_jawab_id FK → pegawais nullable, foto_aset, keterangan. Indeks (unit_kerja_id, status_aset), (kategori_id, kondisi).

### 1.7 `peminjaman_asets`
aset_id FK wajib, peminjam_id FK → pegawais wajib, tanggal_pinjam & tanggal_rencana_kembali wajib, tanggal_kembali_aktual, keperluan wajib, kondisi_saat_pinjam enum, kondisi_saat_kembali enum (+Hilang), status_peminjaman enum (Diajukan, Disetujui, Ditolak, Dipinjam, Dikembalikan, Terlambat, Hilang; default Diajukan), disetujui_oleh, tanggal_persetujuan, catatan. Indeks (status_peminjaman, tanggal_rencana_kembali).

### 1.8 `pemeliharaan_asets`
aset_id FK wajib, jenis_pemeliharaan enum (Preventif, Korektif, Kalibrasi), tanggal_mulai, tanggal_selesai, deskripsi_kerusakan, tindakan_perbaikan, nama_vendor, biaya decimal(18,2), sumber_dana enum (APBN, APBD, Hibah, Swadaya), status_pemeliharaan enum (Dijadwalkan, Sedang Dikerjakan, Selesai, Dibatalkan), file_bukti, dilaporkan_oleh_id FK → pegawais.

### 1.9 `riwayat_mutasis`
pegawai_id FK wajib, jenis_mutasi enum (Mutasi Unit Kerja, Promosi Jabatan, Demosi, Rotasi, Kenaikan Pangkat, Kenaikan Gaji Berkala, Pensiun), unit_asal_id/unit_tujuan_id FK, jabatan_asal_id/jabatan_tujuan_id FK, golongan_asal/golongan_tujuan, tmt wajib, nomor_sk, tanggal_sk, file_sk, alasan wajib, status_pengajuan enum (Draft, Diajukan, Disetujui Pimpinan Unit, Disetujui Kepegawaian, Ditolak, Dibatalkan), diajukan_oleh, tanggal_pengajuan, disetujui_pimpinan_oleh + tanggal, disetujui_kepegawaian_oleh + tanggal, catatan_penolakan.

### 1.10 `pengajuan_cutis`
pegawai_id FK wajib, jenis_cuti enum (Cuti Tahunan, Cuti Sakit, Cuti Melahirkan, Cuti Besar, Cuti Alasan Penting, Cuti di Luar Tanggungan Negara), tanggal_mulai & tanggal_selesai wajib, jumlah_hari_kerja otomatis, alasan wajib, alamat_selama_cuti, kontak_darurat, file_pendukung, sisa_cuti_sebelum, sisa_cuti_sesudah, status_pengajuan enum (Draft, Diajukan, Disetujui Atasan Langsung, Disetujui Kepegawaian, Ditolak, Dibatalkan), pejabat_penyetuju, tanggal_persetujuan, catatan.

### 1.11 `users` (tambahan dari bawaan Laravel)
peran_aplikasi enum (Superadmin, Admin Kepegawaian, Admin Aset, Pimpinan Unit, Operator, Pegawai; default Pegawai), unit_kerja_id FK nullable, pegawai_id FK nullable unik, akun_aktif boolean default true, terakhir_akses_at datetime.

### 1.12 `audit_logs`
user_id FK nullable, email_pengguna, nama_pengguna, peran, aksi enum (Buat, Ubah, Hapus, Lihat Detail, Ekspor, Setujui, Tolak, Masuk, Keluar), nama_entitas, id_record, ringkasan_record, data_sebelum (JSON), data_sesudah (JSON), waktu (terindeks), ip_address. Baris tidak pernah diubah/dihapus aplikasi.

### 1.13 `notifikasis`
user_id FK, judul, pesan, tautan, dibaca_pada, timestamps.

## 2. Aturan Bisnis dan Validasi

**Kepegawaian**
- NIP tepat 18 digit angka dan unik; NIK 16 digit; email valid; tanggal lahir tidak boleh masa depan.
- Baris pegawai pensiun ≤ 12 bulan berlatar kuning muda; dokumen kedaluwarsa ≤ 90 hari berlabel merah.
- Jabatan terisi (pegawai Aktif) melebihi kuota formasi → label merah.
- Impor Excel: pratinjau + validasi per baris (NIP duplikat/format, tanggal, kode unit/jabatan tidak ditemukan); hanya baris valid terpilih yang diimpor.

**Aset/BMN**
- Pengajuan peminjaman hanya untuk aset berstatus Tersedia; persetujuan mengunci baris aset (`lockForUpdate` dalam transaksi) lalu status aset menjadi Dipinjam.
- Pengembalian wajib mengisi kondisi saat kembali; kondisi menurun otomatis membuat catatan Pemeliharaan Korektif; Hilang → status peminjaman Hilang dan aset Dihapuskan.
- Peminjaman melewati tanggal rencana kembali disorot merah dan statusnya menjadi Terlambat.
- Pemeliharaan Sedang Dikerjakan → aset Dalam Perbaikan; Selesai → aset Tersedia dan kondisi Baik.
- QR code memuat `kode_aset`; label cetak 5×3 cm.

**Cuti**
- Kuota Cuti Tahunan 12 hari kerja/tahun; pengajuan melebihi sisa ditolak (dicek saat pengajuan dan persetujuan akhir).
- Hari kerja dihitung Senin–Jumat inklusif.
- Rentang bertumpuk dengan cuti Disetujui Kepegawaian ditolak.
- Cuti Melahirkan maks 90 hari kalender; Cuti Sakit > 14 hari wajib surat dokter; berkas pendukung wajib untuk Cuti Sakit dan Cuti Melahirkan.

**Keamanan**
- Pembatasan data di level kueri (`scopeTerlihatOleh`) + Policy per model; akses URL detail unit lain ditolak 403.
- NIK, NPWP, nomor rekening tersamar `•••• 1234` kecuali Superadmin dan Admin Kepegawaian; nilai sensitif tidak pernah masuk log audit.
- Unggahan hanya PDF/JPG/PNG maks 5 MB.
- Hapus dan tolak selalu dialog konfirmasi menyebut nama record; penolakan wajib alasan.
- Login: rate limit 5 percobaan per email+IP, akun nonaktif ditolak, tanpa registrasi publik.
- Tanpa `spatie/laravel-permission`/`activitylog`: Policy + Gate + Model Observer ditulis manual.

## 3. Matriks Hak Akses

B=Buat, R=Baca, U=Ubah, H=Hapus (lunak), S=Setujui/Tolak. Pembatasan unit berlaku untuk Pimpinan Unit & Operator (unit sendiri + sub-unit); Pegawai hanya data dirinya.

| Peran | Pegawai | Unit/Jabatan | Dokumen | Aset/Kategori | Peminjaman | Pemeliharaan | Mutasi | Cuti | Laporan | Pengguna/Audit |
|---|---|---|---|---|---|---|---|---|---|---|
| Superadmin | BRUH | BRUH | BRUH | BRUH | BRUS | BRUH | BRUS | BRUS | R+ekspor | BRU |
| Admin Kepegawaian | BRUH | BRUH | BRUH | R | R | R | BRUS (akhir) | BRUS (akhir) | R+ekspor | — |
| Admin Aset | R | R | R | BRUH | BRUS | BRUH | — | — | R+ekspor | — |
| Pimpinan Unit | R (unit) | R | R (unit) | R (unit) | R (unit) | R | S (tahap 1, unit) | S (tahap 1, unit) | R+ekspor | — |
| Operator | BRU (unit) | R | B | BRU (unit) | B | BRU | B | B | R+ekspor | — |
| Pegawai | RU (diri, kontak) | R | B (diri) | R (tersedia/dipegang) | B (diri) | B (lapor) | B (diri) | B (diri) | — | — |

## 4. Alur Persetujuan

Mutasi dan Cuti:
1. Pengaju membuat Draft atau langsung Diajukan (pegawai hanya untuk dirinya).
2. Pimpinan Unit/Atasan Langsung dari unit pegawai menyetujui → `Disetujui Pimpinan Unit` / `Disetujui Atasan Langsung`, atau menolak dengan alasan wajib.
3. Admin Kepegawaian memberi persetujuan akhir → `Disetujui Kepegawaian`, atau menolak dengan alasan wajib.
4. Efek akhir mutasi: unit/jabatan/golongan pegawai diperbarui sesuai tujuan (jenis Pensiun → status Pensiun). Efek akhir cuti tahunan: sisa kuota berkurang (`sisa_cuti_sesudah` tercatat).
5. Setiap perubahan status mengirim notifikasi dalam aplikasi ke pengaju; Kotak Persetujuan mengumpulkan item menunggu tindakan pengguna, terlama dulu, dengan angka merah di sidebar.

Peminjaman aset: Diajukan → disetujui Admin Aset (aset menjadi Dipinjam) → Dikembalikan/Terlambat/Hilang; penolakan wajib alasan.

## 5. Perhitungan Otomatis

```
masa_kerja            = selisih tmt_cpns → hari ini (tahun + bulan)
tanggal_pensiun       = tanggal_lahir + 58 tahun   (Pelaksana/Fungsional)
                      = tanggal_lahir + 60 tahun   (Struktural eselon I/II)
penyusutan_per_tahun  = nilai_perolehan / umur_ekonomis_tahun        (Garis Lurus)
umur_terpakai         = tahun sekarang − tahun_perolehan
akumulasi_penyusutan  = min(penyusutan_per_tahun × umur_terpakai, nilai_perolehan)
nilai_buku            = max(nilai_perolehan − akumulasi_penyusutan, 0)
sisa_umur_ekonomis    = max(umur_ekonomis_tahun − umur_terpakai, 0)
jumlah_hari_kerja     = hari Senin–Jumat dalam [tanggal_mulai, tanggal_selesai]
sisa_kuota_cuti       = 12 − Σ hari kerja Cuti Tahunan Disetujui Kepegawaian tahun berjalan
```

Penyusutan dihitung dengan bcmath (presisi rupiah) dan `nilai_buku` disimpan ulang setiap aset disimpan. Metode Saldo Menurun memakai tarif ganda atas nilai perolehan dibagi umur ekonomis; Tanpa Penyusutan menghasilkan nilai buku sama dengan nilai perolehan (mis. tanah).

Contoh terverifikasi: laptop Rp 18.500.000, umur ekonomis 5 tahun, diperoleh 2023 → pada 2026 nilai buku Rp 7.400.000.
