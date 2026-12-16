<?php

namespace App\Http\Controllers;

use App\Exports\AsetExport;
use App\Http\Requests\AsetRequest;
use App\Models\Aset;
use App\Models\Pegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AsetController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Aset::class);

        $asets = Aset::query()
            ->with('penanggungJawab:id,nama') // eager loading: cegah N+1
            ->cari($request->string('cari')->toString())
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->kategori))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            // Peran pegawai hanya melihat aset tanggung jawabnya.
            ->when($request->user()->role->value === 'pegawai',
                fn ($q) => $q->where('pegawai_id', $request->user()->pegawai?->id ?? 0))
            ->orderBy('kode_aset')
            ->paginate(15)
            ->withQueryString();

        return view('aset.index', [
            'asets' => $asets,
            'kategoris' => Aset::distinct()->orderBy('kategori')->pluck('kategori'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Aset::class);

        return view('aset.create', ['pegawais' => Pegawai::aktif()->orderBy('nama')->get(['id', 'nama'])]);
    }

    public function store(AsetRequest $request): RedirectResponse
    {
        Aset::create($request->validated());

        return redirect()->route('aset.index')->with('sukses', 'Aset berhasil ditambahkan.');
    }

    public function show(Aset $aset): View
    {
        Gate::authorize('view', $aset);

        $aset->load(['penanggungJawab', 'peminjaman' => fn ($q) => $q->with('pegawai')->latest()->limit(10)]);

        return view('aset.show', compact('aset'));
    }

    public function edit(Aset $aset): View
    {
        Gate::authorize('update', $aset);

        return view('aset.edit', [
            'aset' => $aset,
            'pegawais' => Pegawai::aktif()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(AsetRequest $request, Aset $aset): RedirectResponse
    {
        $aset->update($request->validated());

        return redirect()->route('aset.show', $aset)->with('sukses', 'Aset berhasil diperbarui.');
    }

    public function destroy(Aset $aset): RedirectResponse
    {
        Gate::authorize('delete', $aset);

        $aset->delete();

        return redirect()->route('aset.index')->with('sukses', 'Aset berhasil dihapus.');
    }

    /** Label QR untuk ditempel di aset fisik; QR mengarah ke halaman detail. */
    public function label(Aset $aset): View
    {
        Gate::authorize('view', $aset);

        return view('aset.label', [
            'aset' => $aset,
            'qr' => QrCode::format('svg')->size(220)->generate(route('aset.show', $aset)),
        ]);
    }

    public function exportExcel(): BinaryFileResponse
    {
        Gate::authorize('ekspor-data');

        return Excel::download(new AsetExport, 'data-aset-'.now()->format('Ymd-His').'.xlsx');
    }

    public function laporanPdf(): Response
    {
        Gate::authorize('ekspor-data');

        $asets = Aset::with('penanggungJawab:id,nama')->orderBy('kategori')->orderBy('kode_aset')->get();

        $totalNilaiBuku = $asets->reduce(
            fn (string $total, Aset $aset) => bcadd($total, $aset->nilaiBuku(), 2),
            '0.00'
        );

        return Pdf::loadView('laporan.aset-pdf', compact('asets', 'totalNilaiBuku'))
            ->setPaper('a4', 'landscape')
            ->download('laporan-aset-'.now()->format('Ymd-His').'.pdf');
    }
}
