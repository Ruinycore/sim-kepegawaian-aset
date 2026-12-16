<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PegawaiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Pegawai::class);

        return response()->json(
            Pegawai::terlihatOleh($request->user())->cari($request->string('cari')->toString())
                ->orderBy('nama_lengkap')
                ->paginate(25)
        );
    }

    public function show(Pegawai $pegawai): JsonResponse
    {
        Gate::authorize('view', $pegawai);

        return response()->json($pegawai->load('asetDipegang'));
    }
}
