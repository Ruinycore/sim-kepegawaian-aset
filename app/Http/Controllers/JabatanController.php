<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Jabatan::class);
        $jabatan = Jabatan::withCount(['pegawai as terisi' => fn ($q) => $q->where('status_aktif', 'Aktif')])
            ->orderBy('jenis_jabatan')->orderBy('nama_jabatan')->get();

        return view('jabatan.index', ['jabatan' => $jabatan]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Jabatan::class);
        Jabatan::create($this->validasi($request));

        return back()->with('sukses', 'Jabatan berhasil ditambahkan.');
    }

    public function update(Request $request, Jabatan $jabatan): RedirectResponse
    {
        $this->authorize('update', $jabatan);
        $jabatan->update($this->validasi($request, $jabatan));

        return back()->with('sukses', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        $this->authorize('delete', $jabatan);
        if ($jabatan->pegawai()->exists()) {
            return back()->withErrors(['jabatan' => 'Jabatan masih dipakai pegawai.']);
        }
        $nama = $jabatan->nama_jabatan;
        $jabatan->delete();

        return back()->with('sukses', 'Jabatan '.$nama.' dipindahkan ke Data Terhapus.');
    }

    private function validasi(Request $request, ?Jabatan $j = null): array
    {
        return $request->validate([
            'kode_jabatan' => ['required', 'string', 'max:30', Rule::unique('jabatans', 'kode_jabatan')->ignore($j)],
            'nama_jabatan' => ['required', 'string', 'max:255'],
            'jenis_jabatan' => ['required', Rule::in(['Struktural', 'Fungsional', 'Pelaksana'])],
            'eselon' => ['required', Rule::in(['I.a', 'I.b', 'II.a', 'II.b', 'III.a', 'III.b', 'IV.a', 'IV.b', 'Non-Eselon'])],
            'tunjangan_jabatan' => ['nullable', 'numeric', 'min:0'],
            'kuota_formasi' => ['required', 'integer', 'min:0'],
            'deskripsi_tugas' => ['nullable', 'string'],
        ]);
    }
}
