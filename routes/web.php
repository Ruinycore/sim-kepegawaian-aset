<?php

use App\Http\Controllers\AsetController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PeminjamanAsetController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Rute ekspor didefinisikan sebelum resource agar tidak tertangkap
    // sebagai parameter {pegawai}/{aset}.
    Route::get('/pegawai/export-excel', [PegawaiController::class, 'exportExcel'])->name('pegawai.export-excel');
    Route::resource('pegawai', PegawaiController::class);

    Route::get('/aset/export-excel', [AsetController::class, 'exportExcel'])->name('aset.export-excel');
    Route::get('/aset/laporan-pdf', [AsetController::class, 'laporanPdf'])->name('aset.laporan-pdf');
    Route::get('/aset/{aset}/label', [AsetController::class, 'label'])->name('aset.label');
    Route::resource('aset', AsetController::class);

    Route::resource('peminjaman', PeminjamanAsetController::class)
        ->only(['index', 'create', 'store'])
        ->parameters(['peminjaman' => 'peminjaman']);
    Route::post('/peminjaman/{peminjaman}/kembalikan', [PeminjamanAsetController::class, 'kembalikan'])
        ->name('peminjaman.kembalikan');

    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
});
