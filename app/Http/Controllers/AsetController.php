<?php

namespace App\Http\Controllers;

use App\Exports\TabelExport;
use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\KategoriAset;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AsetController extends Controller
{
    private function kueriTersaring(Request $request)
    {
        $q = Aset::terlihatOleh($request->user())
            ->with(['kategori:id,nama_kategori,kelompok_bmn,umur_ekonomis_tahun,metode_penyusutan',
                'unitKerja:id,nama_unit', 'penanggungJawab:id,nama_lengkap'])
            ->cari($request->string('cari')->toString() ?: null);
        foreach (['kategori_id', 'unit_kerja_id', 'kondisi', 'status_aset', 'sumber_dana'] as $f) {
            $q->when($request->filled($f), fn ($w) => $w->where($f, $request->input($f)));
        }
        $q->when($request->filled('kelompok_bmn'), fn ($w) => $w->whereHas('kategori',
            fn ($k) => $k->where('kelompok_bmn', $request->input('kelompok_bmn'))));
        $q->when($request->filled('tahun_dari'), fn ($w) => $w->where('tahun_perolehan', '>=', $request->integer('tahun_dari')));
        $q->when($request->filled('tahun_sampai'), fn ($w) => $w->where('tahun_perolehan', '<=', $request->integer('tahun_sampai')));
        $q->when($request->filled('nilai_min'), fn ($w) => $w->where('nilai_perolehan', '>=', $request->input('nilai_min')));
        $q->when($request->filled('nilai_maks'), fn ($w) => $w->where('nilai_perolehan', '<=', $request->input('nilai_maks')));

        return $q->orderBy('kode_aset');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);
        $kueri = $this->kueriTersaring($request);
        $ringkasan = (clone $kueri)->selectRaw('count(*) as total_unit, coalesce(sum(nilai_perolehan),0) as total_perolehan, coalesce(sum(nilai_buku),0) as total_buku, sum(case when kondisi != ? then 1 else 0 end) as total_rusak', ['Baik'])->first();

        return view('aset.index', [
            'aset' => $kueri->paginate(25)->withQueryString(),
            'ringkasan' => $ringkasan,
            'kategori' => KategoriAset::orderBy('nama_kategori')->get(),
            'unitKerja' => UnitKerja::orderBy('nama_unit')->get(['id', 'nama_unit']),
            'mode' => $request->input('mode') === 'kartu' ? 'kartu' : 'tabel',
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Aset::class);

        return view('aset.form', $this->dataForm(new Aset));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Aset::class);
        $data = $this->validasi($request);
        if ($request->hasFile('foto_aset')) {
            $data['foto_aset'] = $this->simpanFoto($request->file('foto_aset'), 'foto-aset');
        }
        $aset = Aset::create($data);

        return redirect()->route('aset.show', $aset)->with('sukses', 'Aset '.$aset->nama_aset.' berhasil ditambahkan.');
    }

    public function show(Aset $aset): View
    {
        $this->authorize('view', $aset);
        AuditLog::catat('Lihat Detail', 'Aset', $aset->id, $aset->nama_aset);
        $aset->load(['kategori', 'unitKerja', 'penanggungJawab',
            'peminjaman' => fn ($q) => $q->with('peminjam:id,nama_lengkap')->latest('tanggal_pinjam'),
            'pemeliharaan' => fn ($q) => $q->latest('tanggal_mulai')]);

        return view('aset.show', ['aset' => $aset,
            'qr' => QrCode::size(160)->generate($aset->kode_aset)]);
    }

    public function edit(Aset $aset): View
    {
        $this->authorize('update', $aset);

        return view('aset.form', $this->dataForm($aset));
    }

    public function update(Request $request, Aset $aset): RedirectResponse
    {
        $this->authorize('update', $aset);
        $data = $this->validasi($request, $aset);
        if ($request->hasFile('foto_aset')) {
            $data['foto_aset'] = $this->simpanFoto($request->file('foto_aset'), 'foto-aset');
        }
        $aset->update($data);

        return redirect()->route('aset.show', $aset)->with('sukses', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Aset $aset): RedirectResponse
    {
        $this->authorize('delete', $aset);
        $nama = $aset->nama_aset;
        $aset->delete();

        return redirect()->route('aset.index')->with('sukses', 'Aset '.$nama.' dipindahkan ke Data Terhapus.');
    }

    /** Usulkan penghapusan: status menjadi Dihapuskan (data tetap tersimpan). */
    public function usulkanPenghapusan(Aset $aset): RedirectResponse
    {
        $this->authorize('update', $aset);
        $aset->update(['status_aset' => 'Dihapuskan']);

        return back()->with('sukses', 'Aset '.$aset->nama_aset.' diusulkan untuk dihapuskan.');
    }

    public function mutasiLokasi(Request $request, Aset $aset): RedirectResponse
    {
        $this->authorize('update', $aset);
        $data = $request->validate(['unit_kerja_id' => ['required', 'exists:unit_kerjas,id'],
            'lokasi_detail' => ['nullable', 'string']]);
        $aset->update($data);

        return back()->with('sukses', 'Lokasi aset berhasil dimutasikan.');
    }

    /** Label QR 5x3 cm siap cetak. */
    public function label(Aset $aset): View
    {
        $this->authorize('view', $aset);

        return view('aset.label', ['aset' => $aset->load('unitKerja'),
            'qr' => QrCode::size(120)->generate($aset->kode_aset)]);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        Gate::authorize('ekspor-data');
        $baris = $this->kueriTersaring($request)->get()->map(fn (Aset $a) => [
            $a->kode_aset, $a->nama_aset, $a->kategori?->nama_kategori, $a->kategori?->kelompok_bmn,
            $a->unitKerja?->nama_unit, $a->lokasi_detail, $a->kondisi, $a->status_aset,
            (float) $a->nilai_perolehan, (float) $a->hitungNilaiBuku(), $a->tahun_perolehan, $a->sumber_dana,
        ])->all();
        AuditLog::catat('Ekspor', 'Aset', null, 'Ekspor Excel daftar aset sesuai filter ('.count($baris).' baris)');

        return Excel::download(new TabelExport(
            ['Kode Aset', 'Nama Aset', 'Kategori', 'Kelompok BMN', 'Unit Kerja', 'Lokasi', 'Kondisi', 'Status', 'Nilai Perolehan', 'Nilai Buku', 'Tahun Perolehan', 'Sumber Dana'],
            $baris), 'daftar-aset.xlsx');
    }

    public function laporanPdf(Request $request): Response
    {
        Gate::authorize('ekspor-data');
        $aset = $this->kueriTersaring($request)->get();
        AuditLog::catat('Ekspor', 'Aset', null, 'Laporan PDF aset ('.$aset->count().' baris)');

        return Pdf::loadView('laporan.aset-pdf', ['aset' => $aset,
            'totalBuku' => $aset->sum(fn (Aset $a) => (float) $a->hitungNilaiBuku())])
            ->setPaper('a4', 'landscape')->download('laporan-aset.pdf');
    }

    private function dataForm(Aset $aset): array
    {
        return ['aset' => $aset, 'kategori' => KategoriAset::orderBy('nama_kategori')->get(),
            'unitKerja' => UnitKerja::orderBy('nama_unit')->get(),
            'pegawai' => Pegawai::orderBy('nama_lengkap')->get(['id', 'nama_lengkap'])];
    }

    private function validasi(Request $request, ?Aset $aset = null): array
    {
        return $request->validate([
            'kode_aset' => ['required', 'string', 'max:40', Rule::unique('asets', 'kode_aset')->ignore($aset)],
            'nomor_registrasi' => ['nullable', 'string', 'max:60'],
            'nama_aset' => ['required', 'string', 'max:255'],
            'kategori_id' => ['required', 'exists:kategori_asets,id'],
            'merk' => ['nullable', 'string'], 'tipe_model' => ['nullable', 'string'], 'nomor_seri' => ['nullable', 'string'],
            'tahun_perolehan' => ['nullable', 'integer', 'between:1950,2100'],
            'tanggal_perolehan' => ['nullable', 'date'],
            'sumber_dana' => ['required', Rule::in(['APBN', 'APBD', 'Hibah', 'Swadaya', 'Lainnya'])],
            'nilai_perolehan' => ['required', 'numeric', 'min:0'],
            'kondisi' => ['required', Rule::in(['Baik', 'Rusak Ringan', 'Rusak Berat'])],
            'status_aset' => ['required', Rule::in(['Tersedia', 'Digunakan', 'Dipinjam', 'Dalam Perbaikan', 'Dihapuskan'])],
            'unit_kerja_id' => ['required', 'exists:unit_kerjas,id'],
            'lokasi_detail' => ['nullable', 'string'],
            'penanggung_jawab_id' => ['nullable', 'exists:pegawais,id'],
            'foto_aset' => $this->aturanFoto(), 'keterangan' => ['nullable', 'string'],
        ]);
    }
}
