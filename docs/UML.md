# Diagram UML — SIM Kepegawaian & Aset

Diagram ditulis dalam Mermaid agar ter-render langsung di GitHub dan mudah
diperbarui bersama kode.

## 1. Use Case (per aktor)

```mermaid
flowchart LR
    SA([Superadmin]) --> UC1[Kelola pengguna & log audit]
    AK([Admin Kepegawaian]) --> UC2[CRUD pegawai, jabatan, unit]
    AK --> UC3[Persetujuan akhir mutasi & cuti]
    AA([Admin Aset]) --> UC4[CRUD aset & kategori]
    AA --> UC5[Setujui peminjaman]
    PU([Pimpinan Unit]) --> UC6[Persetujuan tahap 1 unitnya]
    OP([Operator]) --> UC7[Input & ubah data unitnya]
    PG([Pegawai]) --> UC8[Lihat data diri]
    PG --> UC9[Ajukan cuti & pinjam aset]
    UC2 --> DB[(MySQL)]
    UC4 --> DB
    UC9 --> UC6 --> UC3
```

## 2. Class / ERD (entitas inti)

```mermaid
classDiagram
    class UnitKerja { kode_unit; nama_unit; tipe_unit }
    class Jabatan { kode_jabatan; nama_jabatan; eselon; kuota_formasi }
    class Pegawai { nip; nama_lengkap; golongan; tanggal_pensiun }
    class DokumenPegawai { jenis_dokumen; sudah_diverifikasi }
    class KategoriAset { kode_kategori; kelompok_bmn; umur_ekonomis_tahun }
    class Aset { kode_aset; nilai_perolehan; nilai_buku; kondisi; status_aset }
    class PeminjamanAset { status_peminjaman; tanggal_rencana_kembali }
    class PemeliharaanAset { jenis_pemeliharaan; biaya; status_pemeliharaan }
    class RiwayatMutasi { jenis_mutasi; tmt; status_pengajuan }
    class PengajuanCuti { jenis_cuti; jumlah_hari_kerja; status_pengajuan }
    class User { peran_aplikasi; akun_aktif }
    class LogAudit { aksi; nama_entitas; waktu }
    UnitKerja "1" --> "*" UnitKerja : parent
    UnitKerja "1" --> "*" Pegawai
    Jabatan "1" --> "*" Pegawai
    Pegawai "1" --> "*" DokumenPegawai
    Pegawai "1" --> "*" RiwayatMutasi
    Pegawai "1" --> "*" PengajuanCuti
    KategoriAset "1" --> "*" Aset
    UnitKerja "1" --> "*" Aset
    Aset "1" --> "*" PeminjamanAset
    Aset "1" --> "*" PemeliharaanAset
    Pegawai "1" --> "*" PeminjamanAset : peminjam
    User "0..1" --> "1" Pegawai : pegawai_terkait
    User "1" --> "*" LogAudit
```

## 3. Sequence — persetujuan cuti berjenjang

```mermaid
sequenceDiagram
    actor Pegawai
    actor Pimpinan as Pimpinan Unit
    actor Admin as Admin Kepegawaian
    participant Sistem
    participant DB as MySQL
    Pegawai->>Sistem: Ajukan cuti (validasi kuota, tumpang tindih, berkas)
    Sistem->>DB: Simpan status Diajukan + notifikasi
    Pimpinan->>Sistem: Setujui tahap 1
    Sistem->>DB: Status Disetujui Atasan Langsung
    Admin->>Sistem: Setujui akhir
    Sistem->>DB: Status Disetujui Kepegawaian, kuota berkurang
    Sistem-->>Pegawai: Notifikasi status berubah
```

## 4. Activity — peminjaman aset

```mermaid
flowchart TD
    A[Pegawai memilih aset Tersedia] --> B[Ajukan peminjaman]
    B --> C{Admin Aset setuju?}
    C -- Tidak --> D[Ditolak, wajib alasan]
    C -- Ya --> E[Aset berstatus Dipinjam]
    E --> F{Melewati rencana kembali?}
    F -- Ya --> G[Status Terlambat, sorot merah]
    F -- Tidak --> H[Pengembalian + kondisi wajib]
    G --> H
    H --> I{Kondisi menurun?}
    I -- Ya --> J[Buat pemeliharaan korektif otomatis]
    I -- Tidak --> K[Aset kembali Tersedia]
    J --> K
```
