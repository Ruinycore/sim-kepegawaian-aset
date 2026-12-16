<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\PemeliharaanAset;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PemeliharaanAsetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PemeliharaanAset::class);
        $bulan = $request->filled('bulan') ? Carbon::parse($request->input('bulan').'-01') : Carbon::today()->startOfMonth();
        $q = PemeliharaanAset::with(['aset:id,kode_aset,nama_aset,unit_kerja_id,kategori_id', 'aset.unitKerja:id,nama_unit', 'aset.kategori:id,nama_kategori'])
            ->when($request->filled('status'), fn ($w) => $w->where('status_pemeliharaan', $request->input('status')))
            ->latest('tanggal_mulai');
        $rekapUnit = PemeliharaanAset::join('asets', 'asets.id', '=', 'pemeliharaan_asets.aset_id')
            ->join('unit_kerjas', 'unit_kerjas.id', '=', 'asets.unit_kerja_id')
            ->selectRaw('unit_kerjas.nama_unit, sum(pemeliharaan_asets.biaya) as total, count(*) as jumlah')
            ->groupBy('unit_kerjas.nama_unit')->orderByDesc('total')->get();
        $rekapKategori = PemeliharaanAset::join('asets', 'asets.id', '=', 'pemeliharaan_asets.aset_id')
            ->join('kategori_asets', 'kategori_asets.id', '=', 'asets.kategori_id')
            ->selectRaw('kategori_asets.nama_kategori, sum(pemeliharaan_asets.biaya) as total, count(*) as jumlah')
            ->groupBy('kategori_asets.nama_kategori')->orderByDesc('total')->get();

        return view('pemeliharaan.index', [
            'pemeliharaan' => $q->paginate(25)->withQueryString(),
            'kalender' => PemeliharaanAset::with('aset:id,nama_aset')
                ->whereBetween('tanggal_mulai', [$bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth()])->get(),
            'bulan' => $bulan, 'rekapUnit' => $rekapUnit, 'rekapKategori' => $rekapKategori,
            'aset' => Aset::terlihatOleh($request->user())->orderBy('nama_aset')->get(['id', 'kode_aset', 'nama_aset']),
            'asetTerpilih' => $request->integer('aset_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PemeliharaanAset::class);
        $data = $this->validasi($request);
        if ($request->hasFile('file_bukti')) {
            $data['file_bukti'] = $this->simpanBerkas($request->file('file_bukti'), 'bukti-pemeliharaan');
        }
        $data['dilaporkan_oleh_id'] = $request->user()->pegawai_id;
        $pemeliharaan = PemeliharaanAset::create($data);
        $this->sinkronStatusAset($pemeliharaan);

        return back()->with('sukses', 'Catatan pemeliharaan berhasil ditambahkan.');
    }

    public function update(Request $request, PemeliharaanAset $pemeliharaan): RedirectResponse
    {
        $this->authorize('update', $pemeliharaan);
        $data = $this->validasi($request);
        if ($request->hasFile('file_bukti')) {
            $data['file_bukti'] = $this->simpanBerkas($request->file('file_bukti'), 'bukti-pemeliharaan');
        }
        $pemeliharaan->update($data);
        $this->sinkronStatusAset($pemeliharaan);

        return back()->with('sukses', 'Pemeliharaan berhasil diperbarui.');
    }

    public function destroy(PemeliharaanAset $pemeliharaan): RedirectResponse
    {
        $this->authorize('delete', $pemeliharaan);
        $pemeliharaan->delete();

        return back()->with('sukses', 'Catatan pemeliharaan dipindahkan ke Data Terhapus.');
    }

    private function sinkronStatusAset(PemeliharaanAset $p): void
    {
        if ($p->status_pemeliharaan === 'Sedang Dikerjakan') {
            $p->aset->update(['status_aset' => 'Dalam Perbaikan']);
        } elseif ($p->status_pemeliharaan === 'Selesai') {
            $p->aset->update(['status_aset' => 'Tersedia', 'kondisi' => 'Baik']);
        }
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'aset_id' => ['required', 'exists:asets,id'],
            'jenis_pemeliharaan' => ['required', Rule::in(['Preventif', 'Korektif', 'Kalibrasi'])],
            'tanggal_mulai' => ['nullable', 'date'], 'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'deskripsi_kerusakan' => ['nullable', 'string'], 'tindakan_perbaikan' => ['nullable', 'string'],
            'nama_vendor' => ['nullable', 'string'], 'biaya' => ['nullable', 'numeric', 'min:0'],
            'sumber_dana' => ['required', Rule::in(['APBN', 'APBD', 'Hibah', 'Swadaya'])],
            'status_pemeliharaan' => ['required', Rule::in(['Dijadwalkan', 'Sedang Dikerjakan', 'Selesai', 'Dibatalkan'])],
            'file_bukti' => $this->aturanBerkas(),
        ]);
    }
}
