<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Aset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AsetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Aset::class);

        $asets = Aset::query()
            ->with('penanggungJawab:id,nama')
            ->cari($request->string('cari')->toString())
            ->when($request->user()->role->value === 'pegawai',
                fn ($q) => $q->where('pegawai_id', $request->user()->pegawai?->id ?? 0))
            ->orderBy('kode_aset')
            ->paginate(25);

        $asets->getCollection()->transform(fn (Aset $aset) => array_merge($aset->toArray(), [
            'nilai_buku' => $aset->nilaiBuku(),
            'akumulasi_penyusutan' => $aset->akumulasiPenyusutan(),
        ]));

        return response()->json($asets);
    }

    public function show(Aset $aset): JsonResponse
    {
        Gate::authorize('view', $aset);

        return response()->json(array_merge($aset->load('penanggungJawab')->toArray(), [
            'nilai_buku' => $aset->nilaiBuku(),
            'akumulasi_penyusutan' => $aset->akumulasiPenyusutan(),
            'penyusutan_per_bulan' => $aset->penyusutanPerBulan(),
        ]));
    }
}
