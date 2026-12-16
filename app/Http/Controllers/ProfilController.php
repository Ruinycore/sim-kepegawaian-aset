<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\PengajuanCuti;
use App\Models\RiwayatMutasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['pegawai.unitKerja', 'pegawai.jabatan', 'unitKerja']);

        return view('profil.index', ['user' => $user, 'pegawai' => $user->pegawai,
            'sisaCuti' => $user->pegawai_id ? PengajuanCuti::sisaKuota($user->pegawai_id) : null,
            'mutasi' => $user->pegawai_id ? RiwayatMutasi::where('pegawai_id', $user->pegawai_id)->latest()->limit(5)->get() : collect(),
            'cuti' => $user->pegawai_id ? PengajuanCuti::where('pegawai_id', $user->pegawai_id)->latest()->limit(5)->get() : collect(),
            'notifikasi' => Notifikasi::where('user_id', $user->id)->latest()->limit(10)->get()]);
    }

    /** Pengajuan koreksi data: tercatat sebagai notifikasi ke Admin Kepegawaian. */
    public function koreksi(Request $request): RedirectResponse
    {
        $data = $request->validate(['pesan' => ['required', 'string', 'max:1000']]);
        Notifikasi::kePeran('Admin Kepegawaian', 'Pengajuan koreksi data',
            $request->user()->name.': '.$data['pesan'], route('profil.index'));

        return back()->with('sukses', 'Pengajuan koreksi data telah dikirim ke Admin Kepegawaian.');
    }

    public function bacaNotifikasi(Request $request): RedirectResponse
    {
        Notifikasi::where('user_id', $request->user()->id)->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return back();
    }
}
