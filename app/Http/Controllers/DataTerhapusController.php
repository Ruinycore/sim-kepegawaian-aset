<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\DokumenPegawai;
use App\Models\Jabatan;
use App\Models\KategoriAset;
use App\Models\Pegawai;
use App\Models\PemeliharaanAset;
use App\Models\PeminjamanAset;
use App\Models\PengajuanCuti;
use App\Models\RiwayatMutasi;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Data terhapus lunak: tidak ada penghapusan permanen, semua bisa dipulihkan. */
class DataTerhapusController extends Controller
{
    private function peta(): array
    {
        return ['pegawai' => [Pegawai::class, 'Pegawai', 'nama_lengkap'],
            'aset' => [Aset::class, 'Aset', 'nama_aset'],
            'unit-kerja' => [UnitKerja::class, 'Unit Kerja', 'nama_unit'],
            'jabatan' => [Jabatan::class, 'Jabatan', 'nama_jabatan'],
            'kategori-aset' => [KategoriAset::class, 'Kategori Aset', 'nama_kategori'],
            'dokumen' => [DokumenPegawai::class, 'Dokumen Pegawai', 'jenis_dokumen'],
            'peminjaman' => [PeminjamanAset::class, 'Peminjaman Aset', 'keperluan'],
            'pemeliharaan' => [PemeliharaanAset::class, 'Pemeliharaan Aset', 'jenis_pemeliharaan'],
            'mutasi' => [RiwayatMutasi::class, 'Riwayat Mutasi', 'jenis_mutasi'],
            'cuti' => [PengajuanCuti::class, 'Pengajuan Cuti', 'jenis_cuti']];
    }

    public function index(): View
    {
        Gate::authorize('kelola-pengguna');
        $daftar = collect($this->peta())->map(fn ($v, $kunci) => [
            'kunci' => $kunci, 'label' => $v[1],
            'data' => $v[0]::onlyTrashed()->latest('deleted_at')->get(),
            'kolom' => $v[2],
        ]);

        return view('data-terhapus.index', ['daftar' => $daftar]);
    }

    public function pulihkan(string $jenis, int $id): RedirectResponse
    {
        Gate::authorize('kelola-pengguna');
        abort_unless(isset($this->peta()[$jenis]), 404);
        [$kelas] = $this->peta()[$jenis];
        $kelas::onlyTrashed()->findOrFail($id)->restore();

        return back()->with('sukses', 'Data berhasil dipulihkan.');
    }
}
