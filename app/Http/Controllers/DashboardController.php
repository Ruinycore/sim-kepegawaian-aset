<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\Pegawai;
use App\Models\PeminjamanAset;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $hariIni = Carbon::today();

        // Agregat dihitung di database (bukan memuat semua baris ke PHP).
        $perDepartemen = Pegawai::query()
            ->select('departemen', DB::raw('COUNT(*) as total'))
            ->groupBy('departemen')
            ->orderByDesc('total')
            ->get();

        $perKondisi = Aset::query()
            ->select('kondisi', DB::raw('COUNT(*) as total'))
            ->groupBy('kondisi')
            ->get();

        return view('dashboard', [
            'totalPegawai' => Pegawai::count(),
            'pegawaiAktif' => Pegawai::aktif()->count(),
            'totalAset' => Aset::count(),
            'asetDipakai' => Aset::where('status', 'dipakai')->count(),
            'peminjamanAktif' => PeminjamanAset::aktif()->count(),
            'peminjamanTerlambat' => PeminjamanAset::aktif()
                ->where('tanggal_kembali_rencana', '<', $hariIni)->count(),
            'perDepartemen' => $perDepartemen,
            'perKondisi' => $perKondisi,
            // Pegawai yang pensiun dalam 2 tahun ke depan.
            'mendekatiPensiun' => Pegawai::aktif()
                ->whereDate('tanggal_lahir', '<=', $hariIni->copy()->subYears(Pegawai::USIA_PENSIUN - 2))
                ->orderBy('tanggal_lahir')
                ->limit(5)
                ->get(),
            'auditTerakhir' => auth()->user()->can('lihat-audit-log')
                ? AuditLog::with('user')->latest('created_at')->limit(5)->get()
                : collect(),
        ]);
    }
}
