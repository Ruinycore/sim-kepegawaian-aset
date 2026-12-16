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
        $aset = Aset::terlihatOleh($request->user())->with(['kategori', 'unitKerja', 'penanggungJawab:id,nama_lengkap'])
            ->cari($request->string('cari')->toString() ?: null)->orderBy('kode_aset')->paginate(25);
        $aset->getCollection()->transform(fn (Aset $a) => array_merge($a->toArray(), [
            'nilai_buku' => $a->hitungNilaiBuku(), 'akumulasi_penyusutan' => $a->akumulasiPenyusutan()]));

        return response()->json($aset);
    }

    public function show(Aset $aset): JsonResponse
    {
        Gate::authorize('view', $aset);

        return response()->json(array_merge($aset->load(['kategori', 'unitKerja', 'penanggungJawab'])->toArray(), [
            'nilai_buku' => $aset->hitungNilaiBuku(), 'akumulasi_penyusutan' => $aset->akumulasiPenyusutan(),
            'penyusutan_per_tahun' => $aset->penyusutanPerTahun()]));
    }
}
