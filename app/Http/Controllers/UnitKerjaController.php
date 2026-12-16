<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitKerjaController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', UnitKerja::class);
        $pohon = UnitKerja::with(['kepalaUnit:id,nama_lengkap', 'children.kepalaUnit:id,nama_lengkap',
            'children.children.kepalaUnit:id,nama_lengkap'])
            ->withCount('pegawai')->whereNull('parent_unit_id')->orderBy('nama_unit')->get();
        // Jumlah pegawai tiap simpul (termasuk sub-unit) untuk tampilan pohon.
        $jumlah = Pegawai::selectRaw('unit_kerja_id, count(*) as total')->groupBy('unit_kerja_id')->pluck('total', 'unit_kerja_id');

        return view('unit-kerja.index', ['pohon' => $pohon, 'jumlahPerUnit' => $jumlah,
            'semuaUnit' => UnitKerja::orderBy('nama_unit')->get(),
            'pegawai' => Pegawai::orderBy('nama_lengkap')->get(['id', 'nama_lengkap'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', UnitKerja::class);
        UnitKerja::create($this->validasi($request));

        return back()->with('sukses', 'Unit kerja berhasil ditambahkan.');
    }

    public function update(Request $request, UnitKerja $unitKerja): RedirectResponse
    {
        $this->authorize('update', $unitKerja);
        $unitKerja->update($this->validasi($request, $unitKerja));

        return back()->with('sukses', 'Unit kerja berhasil diperbarui.');
    }

    public function destroy(UnitKerja $unitKerja): RedirectResponse
    {
        $this->authorize('delete', $unitKerja);
        if ($unitKerja->pegawai()->exists() || $unitKerja->children()->exists()) {
            return back()->withErrors(['unit' => 'Unit masih memiliki pegawai/sub-unit, tidak dapat dihapus.']);
        }
        $nama = $unitKerja->nama_unit;
        $unitKerja->delete();

        return back()->with('sukses', 'Unit kerja '.$nama.' dipindahkan ke Data Terhapus.');
    }

    private function validasi(Request $request, ?UnitKerja $u = null): array
    {
        return $request->validate([
            'kode_unit' => ['required', 'string', 'max:30', Rule::unique('unit_kerjas', 'kode_unit')->ignore($u)],
            'nama_unit' => ['required', 'string', 'max:255'],
            'parent_unit_id' => ['nullable', 'exists:unit_kerjas,id'],
            'tipe_unit' => ['required', Rule::in(['Direktorat', 'Bagian', 'Subbagian', 'Seksi', 'UPT'])],
            'kepala_unit_id' => ['nullable', 'exists:pegawais,id'],
            'lokasi' => ['nullable', 'string'], 'status_aktif' => ['boolean'],
        ]);
    }
}
