<?php

namespace App\Http\Controllers;

use App\Models\PeminjamanAset;
use App\Models\PengajuanCuti;
use App\Models\RiwayatMutasi;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Kotak Persetujuan: semua pengajuan menunggu tindakan pengguna, terlama dulu. */
class PersetujuanController extends Controller
{
    public static function jumlahMenunggu($user): int
    {
        // Di-memo per permintaan: dipanggil layout (badge) dan dashboard (KPI).
        static $cache = [];
        return $cache[$user->id] ??= self::daftar($user)->count();
    }

    public static function daftar($user)
    {
        $item = collect();
        $mutasi = RiwayatMutasi::with('pegawai:id,nama_lengkap,unit_kerja_id');
        $cuti = PengajuanCuti::with('pegawai:id,nama_lengkap,unit_kerja_id');
        $pinjam = PeminjamanAset::with(['aset:id,nama_aset,unit_kerja_id', 'peminjam:id,nama_lengkap']);

        if ($user->isSuperadmin() || $user->isPimpinanUnit()) {
            $mutasi->where('status_pengajuan', 'Diajukan');
            $cuti->where('status_pengajuan', 'Diajukan');
            if ($user->isPimpinanUnit()) {
                $mutasi->whereHas('pegawai', fn ($q) => $q->whereIn('unit_kerja_id', $user->unitIds()));
                $cuti->whereHas('pegawai', fn ($q) => $q->whereIn('unit_kerja_id', $user->unitIds()));
            }
            $item = $item->concat($mutasi->get()->map(fn ($m) => ['jenis' => 'Mutasi', 'model' => $m,
                'judul' => $m->jenis_mutasi.' — '.$m->pegawai->nama_lengkap, 'sejak' => $m->created_at,
                'setujui' => route('mutasi.setujui', $m), 'tolak' => route('mutasi.tolak', $m), 'field_tolak' => 'catatan_penolakan']));
            $item = $item->concat($cuti->get()->map(fn ($c) => ['jenis' => 'Cuti', 'model' => $c,
                'judul' => $c->jenis_cuti.' — '.$c->pegawai->nama_lengkap, 'sejak' => $c->created_at,
                'setujui' => route('cuti.setujui', $c), 'tolak' => route('cuti.tolak', $c), 'field_tolak' => 'catatan']));
        }
        if ($user->isSuperadmin() || $user->isAdminKepegawaian()) {
            $item = $item->concat(RiwayatMutasi::with('pegawai:id,nama_lengkap')
                ->where('status_pengajuan', 'Disetujui Pimpinan Unit')->get()
                ->map(fn ($m) => ['jenis' => 'Mutasi', 'model' => $m,
                    'judul' => $m->jenis_mutasi.' — '.$m->pegawai->nama_lengkap, 'sejak' => $m->created_at,
                    'setujui' => route('mutasi.setujui', $m), 'tolak' => route('mutasi.tolak', $m), 'field_tolak' => 'catatan_penolakan']));
            $item = $item->concat(PengajuanCuti::with('pegawai:id,nama_lengkap')
                ->where('status_pengajuan', 'Disetujui Atasan Langsung')->get()
                ->map(fn ($c) => ['jenis' => 'Cuti', 'model' => $c,
                    'judul' => $c->jenis_cuti.' — '.$c->pegawai->nama_lengkap, 'sejak' => $c->created_at,
                    'setujui' => route('cuti.setujui', $c), 'tolak' => route('cuti.tolak', $c), 'field_tolak' => 'catatan']));
        }
        if ($user->isSuperadmin() || $user->isAdminAset()) {
            $item = $item->concat($pinjam->where('status_peminjaman', 'Diajukan')->get()
                ->map(fn ($p) => ['jenis' => 'Peminjaman Aset', 'model' => $p,
                    'judul' => $p->aset->nama_aset.' — '.$p->peminjam->nama_lengkap, 'sejak' => $p->created_at,
                    'setujui' => route('peminjaman.setujui', $p), 'tolak' => route('peminjaman.tolak', $p), 'field_tolak' => 'catatan']));
        }

        return $item->sortBy('sejak')->values();
    }

    public function index(Request $request): View
    {
        return view('persetujuan.index', ['daftar' => self::daftar($request->user())]);
    }
}
