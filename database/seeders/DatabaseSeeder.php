<?php

namespace Database\Seeders;

use App\Models\Aset;
use App\Models\Pegawai;
use App\Models\PeminjamanAset;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo yang deterministik: `php artisan migrate:fresh --seed`
 * selalu menghasilkan keadaan yang sama, jadi aplikasi bisa dibangun
 * ulang kapan saja (mis. setelah VM diganti).
 *
 * Akun demo (kata sandi semua: "password" — GANTI sebelum produksi):
 *   admin@sim.test / hrd@sim.test / manajer@sim.test / pegawai@sim.test
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pengguna = collect([
            ['Admin Sistem', 'admin@sim.test', 'admin'],
            ['Sari HRD', 'hrd@sim.test', 'hrd'],
            ['Budi Manajer', 'manajer@sim.test', 'manajer'],
            ['Andi Pegawai', 'pegawai@sim.test', 'pegawai'],
        ])->mapWithKeys(fn (array $u) => [$u[2] => User::create([
            'name' => $u[0],
            'email' => $u[1],
            'password' => Hash::make('password'),
            'role' => $u[2],
            'is_active' => true,
        ])]);

        // [nama, jabatan, departemen, lahir, masuk, status]
        $dataPegawai = [
            ['Andi Pratama', 'Staf IT', 'IT', '1995-04-12', '2021-02-01', 'aktif'],
            ['Sari Wulandari', 'Kepala HRD', 'HRD', '1990-08-23', '2018-06-15', 'aktif'],
            ['Budi Santoso', 'Manajer Operasional', 'Operasional', '1985-01-30', '2015-03-02', 'aktif'],
            ['Dewi Lestari', 'Staf Keuangan', 'Keuangan', '1993-11-05', '2020-09-07', 'aktif'],
            ['Rina Amelia', 'Staf Pemasaran', 'Pemasaran', '1997-02-18', '2022-01-10', 'aktif'],
            ['Joko Prasetyo', 'Senior Staf IT', 'IT', '1988-07-07', '2016-11-21', 'aktif'],
            ['Maya Kusuma', 'Staf HRD', 'HRD', '1999-05-25', '2023-04-03', 'cuti'],
            ['Agus Wijaya', 'Supervisor Operasional', 'Operasional', '1982-09-14', '2012-08-20', 'aktif'],
            ['Fitri Rahmawati', 'Kepala Keuangan', 'Keuangan', '1987-12-01', '2017-05-08', 'aktif'],
            ['Dedi Kurniawan', 'Staf Operasional', 'Operasional', '1996-03-19', '2021-10-04', 'aktif'],
            // Mendekati pensiun (usia 58 dalam ~1 tahun) untuk demo dashboard.
            ['Hendra Gunawan', 'Kepala Bagian Umum', 'Operasional', Carbon::today()->subYears(57)->format('Y-m-d'), '2005-01-03', 'aktif'],
            ['Lilis Suryani', 'Staf Administrasi', 'HRD', '1994-06-27', '2019-07-15', 'nonaktif'],
        ];

        $pegawais = collect($dataPegawai)->map(function (array $p, int $i) use ($pengguna) {
            return Pegawai::create([
                'user_id' => $p[0] === 'Andi Pratama' ? $pengguna['pegawai']->id : null,
                'nip' => sprintf('198%013d', $i + 1),
                'nama' => $p[0],
                'email' => strtolower(str_replace(' ', '.', $p[0])).'@perusahaan.test',
                'telepon' => '08'.str_pad((string) (1200000000 + $i * 111111), 10, '0'),
                'jabatan' => $p[1],
                'departemen' => $p[2],
                'tanggal_lahir' => $p[3],
                'tanggal_masuk' => $p[4],
                'status' => $p[5],
            ]);
        });

        // [kode, nama, kategori, merek, perolehan, harga, masa manfaat, kondisi, lokasi]
        $dataAset = [
            ['AST-0001', 'Laptop ThinkPad X1', 'Elektronik', 'Lenovo', '-3 years', 18500000, 4, 'baik', 'Ruang IT'],
            ['AST-0002', 'Laptop MacBook Air M2', 'Elektronik', 'Apple', '-1 year', 16999000, 4, 'baik', 'Ruang IT'],
            ['AST-0003', 'Monitor 27 inch 4K', 'Elektronik', 'Dell', '-2 years', 6500000, 5, 'baik', 'Ruang IT'],
            ['AST-0004', 'Printer Laser Warna', 'Elektronik', 'HP', '-4 years', 8900000, 5, 'rusak_ringan', 'Ruang HRD'],
            ['AST-0005', 'Proyektor Full HD', 'Elektronik', 'Epson', '-2 years', 11200000, 5, 'baik', 'Ruang Rapat'],
            ['AST-0006', 'Kursi Kerja Ergonomis', 'Furnitur', 'Informa', '-5 years', 3200000, 8, 'baik', 'Lantai 2'],
            ['AST-0007', 'Meja Kerja 160cm', 'Furnitur', 'Olympic', '-5 years', 2750000, 8, 'baik', 'Lantai 2'],
            ['AST-0008', 'Mobil Operasional Avanza', 'Kendaraan', 'Toyota', '-6 years', 245000000, 8, 'baik', 'Parkiran'],
            ['AST-0009', 'Motor Kurir Beat', 'Kendaraan', 'Honda', '-3 years', 18900000, 8, 'baik', 'Parkiran'],
            ['AST-0010', 'Server Rak 2U', 'Elektronik', 'HPE', '-4 years', 68000000, 5, 'baik', 'Ruang Server'],
            ['AST-0011', 'AC Split 2 PK', 'Peralatan Kantor', 'Daikin', '-7 years', 9800000, 10, 'rusak_berat', 'Lantai 1'],
            ['AST-0012', 'Mesin Fotokopi', 'Peralatan Kantor', 'Canon', '-2 years', 24500000, 5, 'baik', 'Ruang HRD'],
        ];

        $asets = collect($dataAset)->map(fn (array $a) => Aset::create([
            'kode_aset' => $a[0],
            'nama' => $a[1],
            'kategori' => $a[2],
            'merek' => $a[3],
            'nomor_seri' => 'SN-'.str_replace('-', '', $a[0]),
            'tanggal_perolehan' => Carbon::today()->modify($a[4])->format('Y-m-d'),
            'harga_perolehan' => $a[5],
            'masa_manfaat_tahun' => $a[6],
            'nilai_residu' => 0,
            'kondisi' => $a[7],
            'status' => 'tersedia',
            'lokasi' => $a[8],
        ]));

        // Peminjaman aktif: laptop untuk Andi (belum terlambat),
        // proyektor untuk Rina (sudah terlambat, untuk demo peringatan).
        $pinjam = function (Aset $aset, Pegawai $pegawai, int $hariLalu, int $rencanaHari) {
            PeminjamanAset::create([
                'aset_id' => $aset->id,
                'pegawai_id' => $pegawai->id,
                'tanggal_pinjam' => Carbon::today()->subDays($hariLalu),
                'tanggal_kembali_rencana' => Carbon::today()->addDays($rencanaHari),
                'kondisi_saat_pinjam' => 'baik',
                'status' => 'dipinjam',
            ]);
            $aset->update(['status' => 'dipakai', 'pegawai_id' => $pegawai->id]);
        };

        $pinjam($asets[0], $pegawais[0], 30, 60);   // AST-0001 -> Andi
        $pinjam($asets[4], $pegawais[4], 14, -3);   // AST-0005 -> Rina (terlambat)

        // Riwayat peminjaman yang sudah kembali.
        PeminjamanAset::create([
            'aset_id' => $asets[2]->id,
            'pegawai_id' => $pegawais[5]->id,
            'tanggal_pinjam' => Carbon::today()->subDays(90),
            'tanggal_kembali_rencana' => Carbon::today()->subDays(60),
            'tanggal_kembali' => Carbon::today()->subDays(62),
            'kondisi_saat_pinjam' => 'baik',
            'kondisi_saat_kembali' => 'baik',
            'status' => 'dikembalikan',
        ]);
    }
}
