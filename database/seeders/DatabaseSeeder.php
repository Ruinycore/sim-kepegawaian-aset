<?php

namespace Database\Seeders;

use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\DokumenPegawai;
use App\Models\Jabatan;
use App\Models\KategoriAset;
use App\Models\Pegawai;
use App\Models\PemeliharaanAset;
use App\Models\PeminjamanAset;
use App\Models\PengajuanCuti;
use App\Models\RiwayatMutasi;
use App\Models\UnitKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Data contoh deterministik: 5 unit bertingkat, 10 jabatan, 20 pegawai, 8 kategori, 40 aset, 6 akun peran. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Pegawai & aset dibuat DENGAN event agar perhitungan otomatis
        // (masa kerja, tanggal pensiun, nilai buku) terisi; sisanya tanpa
        // event supaya log audit tidak banjir baris seeder.
        $u = Model::withoutEvents(fn () => $this->unit());
        $j = Model::withoutEvents(fn () => $this->jabatan());
        $p = $this->pegawai($u, $j);
        Model::withoutEvents(function () use ($u, $p) {
            $u['dir']->update(['kepala_unit_id' => $p[0]->id]);
            $u['kep']->update(['kepala_unit_id' => $p[1]->id]);
            $u['keu']->update(['kepala_unit_id' => $p[2]->id]);
            $u['tu']->update(['kepala_unit_id' => $p[3]->id]);
            $u['bmn']->update(['kepala_unit_id' => $p[4]->id]);
        });
        $k = Model::withoutEvents(fn () => $this->kategori());
        $a = $this->aset($u, $k, $p);
        Model::withoutEvents(function () use ($u, $p, $a) {
            $this->alur($u, $p, $a);
            $this->pengguna($u, $p);
        });
        AuditLog::catat('Buat', 'Sistem', null, 'Data contoh awal dimuat melalui seeder');
    }

    private function unit(): array
    {
        $dir = UnitKerja::create(['kode_unit' => 'DIR-UMUM', 'nama_unit' => 'Direktorat Umum', 'tipe_unit' => 'Direktorat', 'lokasi' => 'Gedung A']);
        $kep = UnitKerja::create(['kode_unit' => 'BAG-KEPEG', 'nama_unit' => 'Bagian Kepegawaian', 'parent_unit_id' => $dir->id, 'tipe_unit' => 'Bagian', 'lokasi' => 'Gedung A Lantai 2']);
        $keu = UnitKerja::create(['kode_unit' => 'BAG-KEU-BMN', 'nama_unit' => 'Bagian Keuangan dan BMN', 'parent_unit_id' => $dir->id, 'tipe_unit' => 'Bagian', 'lokasi' => 'Gedung A Lantai 3']);
        $tu = UnitKerja::create(['kode_unit' => 'SUB-TU', 'nama_unit' => 'Subbagian Tata Usaha', 'parent_unit_id' => $kep->id, 'tipe_unit' => 'Subbagian', 'lokasi' => 'Gedung A Lantai 2 Ruang 201']);
        $bmn = UnitKerja::create(['kode_unit' => 'SEKSI-BMN', 'nama_unit' => 'Seksi Pengelolaan BMN', 'parent_unit_id' => $keu->id, 'tipe_unit' => 'Seksi', 'lokasi' => 'Gedung B Lantai 1']);

        return compact('dir', 'kep', 'keu', 'tu', 'bmn');
    }

    private function jabatan(): array
    {
        $data = [
            ['DIR', 'Direktur Umum', 'Struktural', 'II.a', 1], ['KABAG-KEPEG', 'Kepala Bagian Kepegawaian', 'Struktural', 'III.a', 1],
            ['KABAG-KEU', 'Kepala Bagian Keuangan dan BMN', 'Struktural', 'III.a', 1], ['KASUB-TU', 'Kepala Subbagian Tata Usaha', 'Struktural', 'IV.a', 1],
            ['KASI-BMN', 'Kepala Seksi Pengelolaan BMN', 'Struktural', 'IV.a', 1], ['ANKEPEG', 'Analis Kepegawaian', 'Fungsional', 'Non-Eselon', 4],
            ['PRAKOM', 'Pranata Komputer', 'Fungsional', 'Non-Eselon', 3], ['ARSIPARIS', 'Arsiparis', 'Fungsional', 'Non-Eselon', 2],
            ['BENDAHARA', 'Bendahara Pengeluaran', 'Pelaksana', 'Non-Eselon', 2], ['PENGELOLA-BMN', 'Pengelola Barang Milik Negara', 'Pelaksana', 'Non-Eselon', 6],
        ];
        $h = [];
        foreach ($data as [$kode,$nama,$jenis,$eselon,$kuota]) {
            $h[$kode] = Jabatan::create(['kode_jabatan' => $kode, 'nama_jabatan' => $nama, 'jenis_jabatan' => $jenis,
                'eselon' => $eselon, 'kuota_formasi' => $kuota, 'tunjangan_jabatan' => 1000000,
                'deskripsi_tugas' => 'Melaksanakan tugas '.$nama.' sesuai ketentuan yang berlaku.']);
        }

        return $h;
    }

    private function pegawai(array $u, array $j): array
    {
        // nama, gelar, lahir, jk, unit, jabatan, golongan, tmt_cpns, pendidikan, status_kepegawaian, status_aktif
        $data = [
            ['Bambang Sutrisno', 'S.E., M.M.', '1967-03-12', 'Laki-laki', 'dir', 'DIR', 'IV/d', '1992-03-01', 'S2', 'PNS', 'Aktif'],
            ['Sri Wahyuni', 'S.H., M.H.', '1972-07-25', 'Perempuan', 'kep', 'KABAG-KEPEG', 'IV/b', '1998-04-01', 'S2', 'PNS', 'Aktif'],
            ['Agus Prasetyo', 'S.E., Ak.', '1975-11-02', 'Laki-laki', 'keu', 'KABAG-KEU', 'IV/a', '2000-12-01', 'S1', 'PNS', 'Aktif'],
            ['Dewi Lestari', 'S.Sos.', '1980-05-17', 'Perempuan', 'tu', 'KASUB-TU', 'III/d', '2005-01-01', 'S1', 'PNS', 'Aktif'],
            ['Rudi Hartono', 'S.T.', '1982-09-30', 'Laki-laki', 'bmn', 'KASI-BMN', 'III/d', '2007-01-01', 'S1', 'PNS', 'Aktif'],
            ['Andi Pratama', 'S.Kom.', '1990-02-14', 'Laki-laki', 'kep', 'ANKEPEG', 'III/b', '2015-04-01', 'S1', 'PNS', 'Aktif'],
            ['Rina Amelia', 'S.Psi.', '1992-08-21', 'Perempuan', 'kep', 'ANKEPEG', 'III/a', '2018-12-01', 'S1', 'PNS', 'Aktif'],
            ['Fajar Nugroho', 'S.Kom.', '1993-01-09', 'Laki-laki', 'tu', 'PRAKOM', 'III/a', '2019-02-01', 'S1', 'PNS', 'Aktif'],
            ['Siti Nurhaliza', 'A.Md.', '1995-06-18', 'Perempuan', 'tu', 'ARSIPARIS', 'II/c', '2020-01-01', 'D3', 'PNS', 'Aktif'],
            ['Budi Santoso', null, '1988-12-05', 'Laki-laki', 'tu', 'ARSIPARIS', 'III/a', '2012-01-01', 'SMA/SMK', 'PNS', 'Aktif'],
            ['Maya Kusuma', 'S.E.', '1991-04-27', 'Perempuan', 'keu', 'BENDAHARA', 'III/b', '2016-03-01', 'S1', 'PNS', 'Aktif'],
            ['Hendra Gunawan', null, '1969-01-20', 'Laki-laki', 'bmn', 'PENGELOLA-BMN', 'III/c', '1994-03-01', 'SMA/SMK', 'PNS', 'Aktif'],
            ['Lilis Suryani', 'A.Md.', '1996-10-11', 'Perempuan', 'bmn', 'PENGELOLA-BMN', 'II/c', '2021-01-01', 'D3', 'PPPK', 'Aktif'],
            ['Dedi Kurniawan', 'S.T.', '1985-03-03', 'Laki-laki', 'bmn', 'PENGELOLA-BMN', 'III/c', '2010-01-01', 'S1', 'PNS', 'Aktif'],
            ['Fitri Rahmawati', 'S.H.', '1994-07-07', 'Perempuan', 'kep', 'ANKEPEG', 'III/a', '2020-12-01', 'S1', 'PNS', 'Cuti'],
            ['Yusuf Hamdani', 'S.Kom.', '1997-09-15', 'Laki-laki', 'tu', 'PRAKOM', 'III/a', '2022-03-01', 'S1', 'PPPK', 'Aktif'],
            ['Novi Anggraini', 'S.E.', '1998-05-23', 'Perempuan', 'keu', 'BENDAHARA', 'III/a', '2023-01-01', 'S1', 'PPPK', 'Aktif'],
            ['Eko Purnomo', null, '1983-06-29', 'Laki-laki', 'bmn', 'PENGELOLA-BMN', 'III/b', '2009-01-01', 'SMA/SMK', 'PNS', 'Tugas Belajar'],
            ['Ratna Sari', 'S.Sos.', '1999-11-19', 'Perempuan', 'kep', 'ANKEPEG', 'III/a', '2024-02-01', 'S1', 'Kontrak', 'Aktif'],
            ['Joko Santoso', null, '1978-02-08', 'Laki-laki', 'tu', 'ARSIPARIS', 'III/b', '2003-01-01', 'SMA/SMK', 'PNS', 'Aktif'],
        ];
        $pangkat = ['II/c' => 'Pengatur', 'III/a' => 'Penata Muda', 'III/b' => 'Penata Muda Tk. I', 'III/c' => 'Penata',
            'III/d' => 'Penata Tk. I', 'IV/a' => 'Pembina', 'IV/b' => 'Pembina Tk. I', 'IV/d' => 'Pembina Utama Madya'];
        $h = [];
        foreach ($data as $i => [$nama,$gelar,$lahir,$jk,$uk,$jb,$gol,$tmt,$pend,$sk,$sa]) {
            $l = Carbon::parse($lahir);
            $t = Carbon::parse($tmt);
            $h[] = Pegawai::create([
                // NIP 18 digit: tanggal lahir + TMT CPNS (YYYYMM) + jenis kelamin + nomor urut
                'nip' => $l->format('Ymd').$t->format('Ym').($jk === 'Laki-laki' ? '1' : '2').str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'nama_lengkap' => $nama, 'gelar_belakang' => $gelar,
                'nik' => '3171'.str_pad(100000000000 + $i * 137, 12, '0', STR_PAD_LEFT),
                'tempat_lahir' => ['Jakarta', 'Bandung', 'Surabaya', 'Semarang', 'Yogyakarta'][$i % 5],
                'tanggal_lahir' => $lahir, 'jenis_kelamin' => $jk,
                'agama' => ['Islam', 'Islam', 'Kristen', 'Islam', 'Katolik', 'Hindu'][$i % 6],
                'status_pernikahan' => $i % 4 === 0 ? 'Belum Kawin' : 'Kawin',
                'alamat' => 'Jl. Merdeka No. '.($i + 1).', Jakarta Pusat',
                'email' => strtolower(str_replace(' ', '.', $nama)).'@instansi.go.id',
                'no_hp' => '0812'.str_pad(10000000 + $i * 7919, 8, '0', STR_PAD_LEFT),
                'unit_kerja_id' => $u[$uk]->id, 'jabatan_id' => $j[$jb]->id,
                'status_kepegawaian' => $sk, 'golongan' => $gol, 'pangkat' => $pangkat[$gol] ?? '-',
                'tmt_cpns' => $tmt, 'tmt_pns' => $t->copy()->addYear()->toDateString(),
                'tmt_golongan' => Carbon::today()->subYears(2)->toDateString(),
                'status_aktif' => $sa, 'pendidikan_terakhir' => $pend,
                'jurusan' => ['Administrasi Negara', 'Manajemen', 'Teknik Informatika', 'Akuntansi', 'Hukum'][$i % 5],
                'nama_institusi' => ['Universitas Indonesia', 'Universitas Gadjah Mada', 'Institut Teknologi Bandung', 'Universitas Diponegoro'][$i % 4],
                'tahun_lulus' => $l->year + 23,
                'npwp' => '09.'.str_pad(100 + $i, 3, '0', STR_PAD_LEFT).'.456.7-012.000',
                'nama_bank' => 'Bank Mandiri',
                'nomor_rekening' => '13700'.str_pad(1000000 + $i * 31337, 7, '0', STR_PAD_LEFT),
            ]);
        }

        return $h;
    }

    private function kategori(): array
    {
        $data = [
            ['KAT-TIK', 'Peralatan Teknologi Informasi', 'Peralatan dan Mesin', 5, 'Garis Lurus'],
            ['KAT-MEB', 'Mebelair dan Perlengkapan Kantor', 'Peralatan dan Mesin', 10, 'Garis Lurus'],
            ['KAT-KEN', 'Kendaraan Dinas', 'Peralatan dan Mesin', 7, 'Garis Lurus'],
            ['KAT-TANAH', 'Tanah Bangunan Kantor', 'Tanah', 0, 'Tanpa Penyusutan'],
            ['KAT-GEDUNG', 'Gedung dan Bangunan Kantor', 'Gedung dan Bangunan', 50, 'Garis Lurus'],
            ['KAT-JARINGAN', 'Jaringan dan Instalasi', 'Jalan Irigasi dan Jaringan', 20, 'Garis Lurus'],
            ['KAT-BUKU', 'Buku dan Bahan Pustaka', 'Aset Tetap Lainnya', 5, 'Garis Lurus'],
            ['KAT-SOFT', 'Perangkat Lunak dan Lisensi', 'Aset Tak Berwujud', 4, 'Garis Lurus'],
        ];
        $h = [];
        foreach ($data as [$kode,$nama,$kel,$umur,$metode]) {
            $h[$kode] = KategoriAset::create(['kode_kategori' => $kode, 'nama_kategori' => $nama, 'kelompok_bmn' => $kel,
                'umur_ekonomis_tahun' => $umur, 'metode_penyusutan' => $metode]);
        }

        return $h;
    }

    private function aset(array $u, array $k, array $p): array
    {
        // nama, kategori, merk, nilai, tahun, kondisi, status, unit
        $data = [
            ['Laptop ThinkPad X1 Carbon', 'KAT-TIK', 'Lenovo', 18500000, 2023, 'Baik', 'Digunakan', 'kep'],
            ['Laptop MacBook Air M2', 'KAT-TIK', 'Apple', 16999000, 2024, 'Baik', 'Tersedia', 'kep'],
            ['Komputer Desktop All-in-One', 'KAT-TIK', 'HP', 12500000, 2022, 'Baik', 'Digunakan', 'tu'],
            ['Monitor 27 inci 4K', 'KAT-TIK', 'Dell', 6500000, 2023, 'Baik', 'Tersedia', 'tu'],
            ['Printer Laser Warna', 'KAT-TIK', 'HP', 8900000, 2021, 'Rusak Ringan', 'Tersedia', 'tu'],
            ['Proyektor Ruang Rapat', 'KAT-TIK', 'Epson', 11200000, 2023, 'Baik', 'Dipinjam', 'kep'],
            ['Server Rak 2U', 'KAT-TIK', 'HPE', 68500000, 2022, 'Baik', 'Digunakan', 'tu'],
            ['Switch Jaringan 48 Port', 'KAT-TIK', 'Cisco', 15750000, 2023, 'Baik', 'Digunakan', 'tu'],
            ['Kamera Dokumentasi', 'KAT-TIK', 'Sony', 14300000, 2024, 'Baik', 'Tersedia', 'kep'],
            ['Tablet Rapat Pimpinan', 'KAT-TIK', 'Samsung', 9200000, 2024, 'Baik', 'Tersedia', 'dir'],
            ['Kursi Kerja Ergonomis', 'KAT-MEB', 'Informa', 2400000, 2022, 'Baik', 'Digunakan', 'kep'],
            ['Meja Kerja 160 cm', 'KAT-MEB', 'Olympic', 1850000, 2022, 'Baik', 'Digunakan', 'kep'],
            ['Lemari Arsip Besi 4 Laci', 'KAT-MEB', 'Lion', 3200000, 2020, 'Baik', 'Digunakan', 'tu'],
            ['Sofa Ruang Tunggu', 'KAT-MEB', 'Informa', 6750000, 2021, 'Rusak Ringan', 'Digunakan', 'dir'],
            ['Meja Rapat 12 Kursi', 'KAT-MEB', 'Custom', 24500000, 2020, 'Baik', 'Digunakan', 'dir'],
            ['Brankas Dokumen', 'KAT-MEB', 'Ichiban', 9800000, 2019, 'Baik', 'Digunakan', 'keu'],
            ['Mobil Dinas Avanza', 'KAT-KEN', 'Toyota', 245000000, 2022, 'Baik', 'Tersedia', 'dir'],
            ['Mobil Dinas Innova', 'KAT-KEN', 'Toyota', 412000000, 2023, 'Baik', 'Digunakan', 'dir'],
            ['Motor Kurir Beat', 'KAT-KEN', 'Honda', 18750000, 2021, 'Rusak Ringan', 'Dalam Perbaikan', 'tu'],
            ['Mobil Operasional Pikap', 'KAT-KEN', 'Suzuki', 198000000, 2020, 'Baik', 'Tersedia', 'bmn'],
            ['Tanah Gedung Kantor Pusat', 'KAT-TANAH', null, 18500000000, 2015, 'Baik', 'Digunakan', 'dir'],
            ['Gedung Kantor A', 'KAT-GEDUNG', null, 24500000000, 2016, 'Baik', 'Digunakan', 'dir'],
            ['Gedung Arsip B', 'KAT-GEDUNG', null, 6200000000, 2018, 'Baik', 'Digunakan', 'tu'],
            ['Instalasi Jaringan LAN', 'KAT-JARINGAN', 'Belden', 385000000, 2021, 'Baik', 'Digunakan', 'tu'],
            ['Genset 100 kVA', 'KAT-JARINGAN', 'Perkins', 475000000, 2020, 'Baik', 'Digunakan', 'bmn'],
            ['AC Split 2 PK', 'KAT-TIK', 'Daikin', 7350000, 2020, 'Rusak Berat', 'Tersedia', 'bmn'],
            ['AC Split 1 PK', 'KAT-TIK', 'Panasonic', 4900000, 2023, 'Baik', 'Digunakan', 'kep'],
            ['Mesin Fotokopi', 'KAT-TIK', 'Canon', 32750000, 2021, 'Baik', 'Digunakan', 'tu'],
            ['Pemindai Dokumen Kecepatan Tinggi', 'KAT-TIK', 'Fujitsu', 21900000, 2023, 'Baik', 'Digunakan', 'tu'],
            ['Koleksi Buku Peraturan', 'KAT-BUKU', null, 45000000, 2022, 'Baik', 'Digunakan', 'kep'],
            ['Lisensi Microsoft 365 (50 pengguna)', 'KAT-SOFT', 'Microsoft', 78000000, 2025, 'Baik', 'Digunakan', 'tu'],
            ['Lisensi Antivirus Endpoint', 'KAT-SOFT', 'Kaspersky', 24500000, 2025, 'Baik', 'Digunakan', 'tu'],
            ['Laptop Dell Latitude', 'KAT-TIK', 'Dell', 14250000, 2022, 'Baik', 'Digunakan', 'keu'],
            ['Komputer Kasir Keuangan', 'KAT-TIK', 'Lenovo', 10800000, 2023, 'Baik', 'Digunakan', 'keu'],
            ['Printer Dot Matrix', 'KAT-TIK', 'Epson', 3600000, 2019, 'Rusak Berat', 'Tersedia', 'keu'],
            ['Kursi Rapat', 'KAT-MEB', 'Chitose', 950000, 2023, 'Baik', 'Digunakan', 'bmn'],
            ['Rak Gudang BMN', 'KAT-MEB', 'Bostinco', 5400000, 2021, 'Baik', 'Digunakan', 'bmn'],
            ['Handy Talky Set', 'KAT-TIK', 'Motorola', 6200000, 2023, 'Baik', 'Tersedia', 'bmn'],
            ['Drone Dokumentasi', 'KAT-TIK', 'DJI', 16800000, 2024, 'Baik', 'Tersedia', 'bmn'],
            ['UPS Ruang Server', 'KAT-JARINGAN', 'APC', 38900000, 2022, 'Baik', 'Digunakan', 'tu'],
        ];
        $h = [];
        foreach ($data as $i => [$nama,$kat,$merk,$nilai,$tahun,$kondisi,$status,$uk]) {
            $h[] = Aset::create([
                'kode_aset' => 'BMN-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'nomor_registrasi' => 'REG-'.$tahun.'-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'nama_aset' => $nama, 'kategori_id' => $k[$kat]->id, 'merk' => $merk,
                'tipe_model' => $merk ? $merk.' Seri '.($i + 1) : null,
                'nomor_seri' => $merk ? 'SN'.str_pad(100000 + $i * 17, 8, '0', STR_PAD_LEFT) : null,
                'tahun_perolehan' => $tahun,
                'tanggal_perolehan' => $tahun.'-'.str_pad(($i % 12) + 1, 2, '0', STR_PAD_LEFT).'-15',
                'sumber_dana' => $i % 7 === 0 ? 'Hibah' : 'APBN', 'nilai_perolehan' => $nilai,
                'kondisi' => $kondisi, 'status_aset' => $status, 'unit_kerja_id' => $u[$uk]->id,
                'lokasi_detail' => 'Gedung '.($i % 2 ? 'B' : 'A').' Lantai '.(($i % 3) + 1).' Ruang '.(101 + $i),
                'penanggung_jawab_id' => $status === 'Digunakan' ? $p[$i % 20]->id : null,
            ]);
        }

        return $h;
    }

    private function alur(array $u, array $p, array $a): void
    {
        $t = Carbon::today();
        DokumenPegawai::create(['pegawai_id' => $p[5]->id, 'jenis_dokumen' => 'Ijazah', 'nomor_dokumen' => 'IJZ-2014-001',
            'tanggal_terbit' => '2014-08-20', 'sudah_diverifikasi' => true, 'diverifikasi_oleh' => 'Admin Kepegawaian',
            'tanggal_verifikasi' => $t->copy()->subDays(30)->toDateString()]);
        DokumenPegawai::create(['pegawai_id' => $p[5]->id, 'jenis_dokumen' => 'Sertifikat Diklat', 'nomor_dokumen' => 'DIKLAT-2025-114',
            'tanggal_terbit' => '2025-02-10', 'tanggal_kedaluwarsa' => $t->copy()->addDays(45)->toDateString()]);
        DokumenPegawai::create(['pegawai_id' => $p[1]->id, 'jenis_dokumen' => 'SK Jabatan', 'nomor_dokumen' => 'SK-821/2023',
            'tanggal_terbit' => '2023-01-15', 'sudah_diverifikasi' => true, 'diverifikasi_oleh' => 'Superadmin', 'tanggal_verifikasi' => '2023-01-20']);

        PeminjamanAset::create(['aset_id' => $a[8]->id, 'peminjam_id' => $p[5]->id,
            'tanggal_pinjam' => $t->copy()->addDays(2)->toDateString(), 'tanggal_rencana_kembali' => $t->copy()->addDays(4)->toDateString(),
            'keperluan' => 'Dokumentasi kegiatan sosialisasi kepegawaian', 'kondisi_saat_pinjam' => 'Baik', 'status_peminjaman' => 'Diajukan']);
        PeminjamanAset::create(['aset_id' => $a[5]->id, 'peminjam_id' => $p[6]->id,
            'tanggal_pinjam' => $t->copy()->subDays(10)->toDateString(), 'tanggal_rencana_kembali' => $t->copy()->subDays(3)->toDateString(),
            'keperluan' => 'Presentasi rapat koordinasi', 'kondisi_saat_pinjam' => 'Baik', 'status_peminjaman' => 'Terlambat',
            'disetujui_oleh' => 'Admin Aset', 'tanggal_persetujuan' => $t->copy()->subDays(11)->toDateString()]);
        PeminjamanAset::create(['aset_id' => $a[9]->id, 'peminjam_id' => $p[7]->id,
            'tanggal_pinjam' => $t->copy()->subDays(20)->toDateString(), 'tanggal_rencana_kembali' => $t->copy()->subDays(18)->toDateString(),
            'tanggal_kembali_aktual' => $t->copy()->subDays(18)->toDateString(), 'keperluan' => 'Rapat pimpinan',
            'kondisi_saat_pinjam' => 'Baik', 'kondisi_saat_kembali' => 'Baik', 'status_peminjaman' => 'Dikembalikan',
            'disetujui_oleh' => 'Admin Aset', 'tanggal_persetujuan' => $t->copy()->subDays(21)->toDateString()]);

        PemeliharaanAset::create(['aset_id' => $a[24]->id, 'jenis_pemeliharaan' => 'Preventif',
            'tanggal_mulai' => $t->copy()->subDays(7)->toDateString(),
            'deskripsi_kerusakan' => 'Pemeliharaan berkala genset triwulanan', 'status_pemeliharaan' => 'Dijadwalkan',
            'dilaporkan_oleh_id' => $p[13]->id]);
        PemeliharaanAset::create(['aset_id' => $a[18]->id, 'jenis_pemeliharaan' => 'Korektif',
            'tanggal_mulai' => $t->copy()->subDays(2)->toDateString(), 'deskripsi_kerusakan' => 'Mesin sulit menyala, aki lemah',
            'tindakan_perbaikan' => 'Penggantian aki dan servis berkala', 'nama_vendor' => 'Bengkel Resmi Honda', 'biaya' => 850000,
            'status_pemeliharaan' => 'Sedang Dikerjakan', 'dilaporkan_oleh_id' => $p[8]->id]);
        PemeliharaanAset::create(['aset_id' => $a[6]->id, 'jenis_pemeliharaan' => 'Preventif',
            'tanggal_mulai' => $t->copy()->subMonths(2)->toDateString(),
            'tanggal_selesai' => $t->copy()->subMonths(2)->addDay()->toDateString(),
            'tindakan_perbaikan' => 'Pembersihan dan pembaruan firmware', 'nama_vendor' => 'PT Solusi Teknologi', 'biaya' => 2500000,
            'status_pemeliharaan' => 'Selesai', 'dilaporkan_oleh_id' => $p[7]->id]);

        RiwayatMutasi::create(['pegawai_id' => $p[5]->id, 'jenis_mutasi' => 'Kenaikan Pangkat',
            'golongan_asal' => 'III/a', 'golongan_tujuan' => 'III/b', 'tmt' => $t->copy()->subYear()->toDateString(),
            'nomor_sk' => 'SK-KP/2025/041', 'alasan' => 'Memenuhi syarat kenaikan pangkat reguler',
            'status_pengajuan' => 'Disetujui Kepegawaian', 'diajukan_oleh' => $p[5]->nama_lengkap,
            'tanggal_pengajuan' => $t->copy()->subYear()->subMonth()->toDateString()]);
        RiwayatMutasi::create(['pegawai_id' => $p[12]->id, 'jenis_mutasi' => 'Mutasi Unit Kerja',
            'unit_asal_id' => $u['bmn']->id, 'unit_tujuan_id' => $u['tu']->id,
            'tmt' => $t->copy()->addMonth()->toDateString(),
            'alasan' => 'Kebutuhan tenaga di Subbagian Tata Usaha', 'status_pengajuan' => 'Diajukan',
            'diajukan_oleh' => $p[12]->nama_lengkap, 'tanggal_pengajuan' => $t->copy()->subDays(2)->toDateString()]);

        PengajuanCuti::create(['pegawai_id' => $p[5]->id, 'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $t->copy()->subMonths(3)->startOfWeek()->toDateString(),
            'tanggal_selesai' => $t->copy()->subMonths(3)->startOfWeek()->addDays(4)->toDateString(),
            'jumlah_hari_kerja' => 5, 'alasan' => 'Keperluan keluarga', 'sisa_cuti_sebelum' => 12, 'sisa_cuti_sesudah' => 7,
            'status_pengajuan' => 'Disetujui Kepegawaian', 'pejabat_penyetuju' => 'Admin Kepegawaian',
            'tanggal_persetujuan' => $t->copy()->subMonths(3)->subWeek()->toDateString()]);
        PengajuanCuti::create(['pegawai_id' => $p[6]->id, 'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $t->copy()->addWeeks(2)->startOfWeek()->toDateString(),
            'tanggal_selesai' => $t->copy()->addWeeks(2)->startOfWeek()->addDays(2)->toDateString(),
            'jumlah_hari_kerja' => 3, 'alasan' => 'Liburan keluarga', 'status_pengajuan' => 'Diajukan']);
    }

    private function pengguna(array $u, array $p): void
    {
        $data = [
            ['Superadmin', 'superadmin@sim.test', 'Superadmin', null, null],
            ['Admin Kepegawaian', 'admin.kepegawaian@sim.test', 'Admin Kepegawaian', $u['kep']->id, null],
            ['Admin Aset', 'admin.aset@sim.test', 'Admin Aset', $u['keu']->id, $p[4]->id],
            ['Sri Wahyuni', 'pimpinan@sim.test', 'Pimpinan Unit', $u['kep']->id, $p[1]->id],
            ['Operator Tata Usaha', 'operator@sim.test', 'Operator', $u['tu']->id, $p[8]->id],
            ['Andi Pratama', 'pegawai@sim.test', 'Pegawai', $u['kep']->id, $p[5]->id],
        ];
        foreach ($data as [$nama,$email,$peran,$unitId,$pegawaiId]) {
            User::create(['name' => $nama, 'email' => $email, 'password' => Hash::make('password'),
                'peran_aplikasi' => $peran, 'unit_kerja_id' => $unitId, 'pegawai_id' => $pegawaiId, 'akun_aktif' => true]);
        }
    }
}
