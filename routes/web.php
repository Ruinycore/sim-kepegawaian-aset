<?php

use App\Http\Controllers\AsetController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataTerhapusController;
use App\Http\Controllers\DokumenPegawaiController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\KategoriAsetController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PemeliharaanAsetController;
use App\Http\Controllers\PeminjamanAsetController;
use App\Http\Controllers\PencarianController;
use App\Http\Controllers\PengajuanCutiController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RiwayatMutasiController;
use App\Http\Controllers\UnitKerjaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pencarian', [PencarianController::class, 'index'])->name('pencarian');
    Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('persetujuan.index');
    Route::get('/profil-saya', [ProfilController::class, 'index'])->name('profil.index');
    Route::post('/profil-saya/koreksi', [ProfilController::class, 'koreksi'])->name('profil.koreksi');
    Route::post('/notifikasi/baca', [ProfilController::class, 'bacaNotifikasi'])->name('notifikasi.baca');

    // Kepegawaian (rute khusus sebelum resource)
    Route::get('/pegawai/export-excel', [PegawaiController::class, 'exportExcel'])->name('pegawai.export-excel');
    Route::get('/pegawai/template-impor', [PegawaiController::class, 'templateImpor'])->name('pegawai.template-impor');
    Route::post('/pegawai/impor-pratinjau', [PegawaiController::class, 'imporPratinjau'])->name('pegawai.impor-pratinjau');
    Route::post('/pegawai/impor-simpan', [PegawaiController::class, 'imporSimpan'])->name('pegawai.impor-simpan');
    Route::resource('pegawai', PegawaiController::class);
    Route::post('/pegawai/{pegawai}/dokumen', [DokumenPegawaiController::class, 'store'])->name('dokumen.store');
    Route::post('/dokumen/{dokumen}/verifikasi', [DokumenPegawaiController::class, 'verifikasi'])->name('dokumen.verifikasi');
    Route::delete('/dokumen/{dokumen}', [DokumenPegawaiController::class, 'destroy'])->name('dokumen.destroy');
    Route::resource('unit-kerja', UnitKerjaController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['unit-kerja' => 'unitKerja']);
    Route::resource('jabatan', JabatanController::class)->only(['index', 'store', 'update', 'destroy']);

    // Aset / BMN
    Route::get('/aset/export-excel', [AsetController::class, 'exportExcel'])->name('aset.export-excel');
    Route::get('/aset/laporan-pdf', [AsetController::class, 'laporanPdf'])->name('aset.laporan-pdf');
    Route::get('/aset/{aset}/label', [AsetController::class, 'label'])->name('aset.label');
    Route::post('/aset/{aset}/usulkan-penghapusan', [AsetController::class, 'usulkanPenghapusan'])->name('aset.penghapusan');
    Route::post('/aset/{aset}/mutasi-lokasi', [AsetController::class, 'mutasiLokasi'])->name('aset.mutasi-lokasi');
    Route::resource('aset', AsetController::class);
    Route::resource('kategori-aset', KategoriAsetController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['kategori-aset' => 'kategoriAset']);
    Route::resource('peminjaman', PeminjamanAsetController::class)->only(['index', 'create', 'store'])
        ->parameters(['peminjaman' => 'peminjaman']);
    Route::post('/peminjaman/{peminjaman}/setujui', [PeminjamanAsetController::class, 'setujui'])->name('peminjaman.setujui');
    Route::post('/peminjaman/{peminjaman}/tolak', [PeminjamanAsetController::class, 'tolak'])->name('peminjaman.tolak');
    Route::post('/peminjaman/{peminjaman}/kembalikan', [PeminjamanAsetController::class, 'kembalikan'])->name('peminjaman.kembalikan');
    Route::resource('pemeliharaan', PemeliharaanAsetController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['pemeliharaan' => 'pemeliharaan']);

    // Alur kerja
    Route::resource('mutasi', RiwayatMutasiController::class)->only(['index', 'store'])
        ->parameters(['mutasi' => 'mutasi']);
    Route::post('/mutasi/{mutasi}/ajukan', [RiwayatMutasiController::class, 'ajukan'])->name('mutasi.ajukan');
    Route::post('/mutasi/{mutasi}/setujui', [RiwayatMutasiController::class, 'setujui'])->name('mutasi.setujui');
    Route::post('/mutasi/{mutasi}/tolak', [RiwayatMutasiController::class, 'tolak'])->name('mutasi.tolak');
    Route::resource('cuti', PengajuanCutiController::class)->only(['index', 'store'])
        ->parameters(['cuti' => 'cuti']);
    Route::post('/cuti/{cuti}/ajukan', [PengajuanCutiController::class, 'ajukan'])->name('cuti.ajukan');
    Route::post('/cuti/{cuti}/setujui', [PengajuanCutiController::class, 'setujui'])->name('cuti.setujui');
    Route::post('/cuti/{cuti}/tolak', [PengajuanCutiController::class, 'tolak'])->name('cuti.tolak');

    // Laporan, audit, pengguna, data terhapus
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('laporan.ekspor');
    Route::get('/laporan/siap-pakai/{kunci}', [LaporanController::class, 'siapPakaiTampil'])->name('laporan.siap-pakai');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/audit-log/ekspor', [AuditLogController::class, 'ekspor'])->name('audit.ekspor');
    Route::resource('pengguna', PenggunaController::class)->only(['index', 'store', 'update'])
        ->parameters(['pengguna' => 'pengguna']);
    Route::get('/data-terhapus', [DataTerhapusController::class, 'index'])->name('data-terhapus.index');
    Route::post('/data-terhapus/{jenis}/{id}/pulihkan', [DataTerhapusController::class, 'pulihkan'])->name('data-terhapus.pulihkan');
});
