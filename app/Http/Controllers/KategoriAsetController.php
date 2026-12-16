<?php

namespace App\Http\Controllers;

use App\Models\KategoriAset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriAsetController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', KategoriAset::class);

        return view('kategori-aset.index', ['kategori' => KategoriAset::withCount('aset')->orderBy('nama_kategori')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', KategoriAset::class);
        KategoriAset::create($this->validasi($request));

        return back()->with('sukses', 'Kategori aset berhasil ditambahkan.');
    }

    public function update(Request $request, KategoriAset $kategoriAset): RedirectResponse
    {
        $this->authorize('update', $kategoriAset);
        $kategoriAset->update($this->validasi($request, $kategoriAset));

        return back()->with('sukses', 'Kategori aset berhasil diperbarui.');
    }

    public function destroy(KategoriAset $kategoriAset): RedirectResponse
    {
        $this->authorize('delete', $kategoriAset);
        if ($kategoriAset->aset()->exists()) {
            return back()->withErrors(['kategori' => 'Kategori masih dipakai aset.']);
        }
        $kategoriAset->delete();

        return back()->with('sukses', 'Kategori dipindahkan ke Data Terhapus.');
    }

    private function validasi(Request $request, ?KategoriAset $k = null): array
    {
        return $request->validate([
            'kode_kategori' => ['required', 'string', 'max:30', Rule::unique('kategori_asets', 'kode_kategori')->ignore($k)],
            'nama_kategori' => ['required', 'string', 'max:255'],
            'kelompok_bmn' => ['required', Rule::in(['Tanah', 'Peralatan dan Mesin', 'Gedung dan Bangunan', 'Jalan Irigasi dan Jaringan', 'Aset Tetap Lainnya', 'Aset Tak Berwujud'])],
            'umur_ekonomis_tahun' => ['required', 'integer', 'min:0', 'max:100'],
            'metode_penyusutan' => ['required', Rule::in(['Garis Lurus', 'Saldo Menurun', 'Tanpa Penyusutan'])],
        ]);
    }
}
