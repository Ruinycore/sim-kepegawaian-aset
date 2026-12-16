<?php

namespace App\Http\Controllers;

use App\Exports\PegawaiExport;
use App\Http\Requests\PegawaiRequest;
use App\Models\Pegawai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PegawaiController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Pegawai::class);

        $pegawais = Pegawai::query()
            ->cari($request->string('cari')->toString())
            ->when($request->filled('departemen'), fn ($q) => $q->where('departemen', $request->departemen))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('pegawai.index', [
            'pegawais' => $pegawais,
            'departemens' => Pegawai::distinct()->orderBy('departemen')->pluck('departemen'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Pegawai::class);

        return view('pegawai.create');
    }

    public function store(PegawaiRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('foto');

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request->file('foto'));
        }

        Pegawai::create($data);

        return redirect()->route('pegawai.index')->with('sukses', 'Data pegawai berhasil ditambahkan.');
    }

    public function show(Pegawai $pegawai): View
    {
        Gate::authorize('view', $pegawai);

        $pegawai->load(['asetDipegang', 'peminjaman' => fn ($q) => $q->with('aset')->latest()->limit(10)]);

        return view('pegawai.show', compact('pegawai'));
    }

    public function edit(Pegawai $pegawai): View
    {
        Gate::authorize('update', $pegawai);

        return view('pegawai.edit', compact('pegawai'));
    }

    public function update(PegawaiRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $data = $request->safe()->except('foto');

        if ($request->hasFile('foto')) {
            if ($pegawai->foto) {
                Storage::disk('public')->delete($pegawai->foto);
            }
            $data['foto'] = $this->simpanFoto($request->file('foto'));
        }

        $pegawai->update($data);

        return redirect()->route('pegawai.show', $pegawai)->with('sukses', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        Gate::authorize('delete', $pegawai);

        $pegawai->delete(); // soft delete: riwayat tetap ada untuk audit

        return redirect()->route('pegawai.index')->with('sukses', 'Data pegawai berhasil dihapus.');
    }

    public function exportExcel(): BinaryFileResponse
    {
        Gate::authorize('ekspor-data');

        return Excel::download(new PegawaiExport, 'data-pegawai-'.now()->format('Ymd-His').'.xlsx');
    }

    /**
     * Simpan foto dengan resize maks 400x400 memakai GD, supaya foto kamera
     * 5 MB tidak membebani storage dan halaman daftar.
     */
    private function simpanFoto($file): string
    {
        $path = $file->store('foto-pegawai', 'public');
        $penuh = Storage::disk('public')->path($path);

        $gambar = match ($file->getMimeType()) {
            'image/png' => @imagecreatefrompng($penuh),
            'image/webp' => @imagecreatefromwebp($penuh),
            default => @imagecreatefromjpeg($penuh),
        };

        if ($gambar) {
            $lebar = imagesx($gambar);
            $tinggi = imagesy($gambar);
            $skala = min(1, 400 / max($lebar, $tinggi));

            if ($skala < 1) {
                $kecil = imagescale($gambar, (int) ($lebar * $skala), (int) ($tinggi * $skala));
                imagejpeg($kecil, $penuh, 85);
                imagedestroy($kecil);
            }
            imagedestroy($gambar);
        }

        return $path;
    }
}
