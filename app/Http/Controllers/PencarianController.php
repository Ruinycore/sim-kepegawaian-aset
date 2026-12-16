<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\RiwayatMutasi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PencarianController extends Controller
{
    public function index(Request $request): View
    {
        $kata = $request->string('q')->toString();
        $user = $request->user();

        return view('pencarian.index', ['kata' => $kata,
            'pegawai' => $kata ? Pegawai::terlihatOleh($user)->cari($kata)->limit(10)->get() : collect(),
            'aset' => $kata ? Aset::terlihatOleh($user)->cari($kata)->limit(10)->get() : collect(),
            'mutasi' => $kata ? RiwayatMutasi::terlihatOleh($user)->with('pegawai:id,nama_lengkap')
                ->whereHas('pegawai', fn ($q) => $q->where('nama_lengkap', 'like', "%{$kata}%"))->limit(10)->get() : collect(),
            'cuti' => $kata ? PengajuanCuti::terlihatOleh($user)->with('pegawai:id,nama_lengkap')
                ->whereHas('pegawai', fn ($q) => $q->where('nama_lengkap', 'like', "%{$kata}%"))->limit(10)->get() : collect(),
        ]);
    }
}
