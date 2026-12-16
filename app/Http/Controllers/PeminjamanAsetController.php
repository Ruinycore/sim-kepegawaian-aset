<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Pegawai;
use App\Models\PeminjamanAset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeminjamanAsetController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PeminjamanAset::class);

        $peminjamans = PeminjamanAset::query()
            ->with(['aset:id,kode_aset,nama', 'pegawai:id,nama']) // eager loading
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('peminjaman.index', compact('peminjamans'));
    }

    public function create(): View
    {
        Gate::authorize('create', PeminjamanAset::class);

        return view('peminjaman.create', [
            'asets' => Aset::where('status', 'tersedia')->orderBy('kode_aset')->get(),
            'pegawais' => Pegawai::aktif()->orderBy('nama')->get(['id', 'nama', 'departemen']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', PeminjamanAset::class);

        $data = $request->validate([
            'aset_id' => ['required', 'exists:asets,id'],
            'pegawai_id' => ['required', 'exists:pegawais,id'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_kembali_rencana' => ['nullable', 'date', 'after_or_equal:tanggal_pinjam'],
            'kondisi_saat_pinjam' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        // Transaksi: peminjaman + perubahan status aset harus atomik,
        // dan aset dikunci supaya tidak dipinjam dua orang bersamaan.
        DB::transaction(function () use ($data) {
            $aset = Aset::lockForUpdate()->findOrFail($data['aset_id']);

            abort_if($aset->status !== 'tersedia', 422, 'Aset ini sedang tidak tersedia.');

            PeminjamanAset::create($data + ['status' => 'dipinjam']);
            $aset->update(['status' => 'dipakai', 'pegawai_id' => $data['pegawai_id']]);
        });

        return redirect()->route('peminjaman.index')->with('sukses', 'Peminjaman berhasil dicatat.');
    }

    /** Catat pengembalian aset. */
    public function kembalikan(Request $request, PeminjamanAset $peminjaman): RedirectResponse
    {
        Gate::authorize('update', $peminjaman);

        $data = $request->validate([
            'kondisi_saat_kembali' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
        ]);

        abort_if($peminjaman->status === 'dikembalikan', 422, 'Aset ini sudah dikembalikan.');

        DB::transaction(function () use ($peminjaman, $data) {
            $peminjaman->update($data + [
                'tanggal_kembali' => now()->toDateString(),
                'status' => 'dikembalikan',
            ]);
            $peminjaman->aset->update([
                'status' => 'tersedia',
                'pegawai_id' => null,
                'kondisi' => $data['kondisi_saat_kembali'],
            ]);
        });

        return redirect()->route('peminjaman.index')->with('sukses', 'Pengembalian aset berhasil dicatat.');
    }
}
