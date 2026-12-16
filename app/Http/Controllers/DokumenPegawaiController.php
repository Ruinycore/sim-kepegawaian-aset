<?php

namespace App\Http\Controllers;

use App\Models\DokumenPegawai;
use App\Models\Pegawai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DokumenPegawaiController extends Controller
{
    public function store(Request $request, Pegawai $pegawai): RedirectResponse
    {
        $this->authorize('create', DokumenPegawai::class);
        $data = $request->validate([
            'jenis_dokumen' => ['required', Rule::in(['Ijazah', 'Transkrip Nilai', 'SK CPNS', 'SK PNS', 'SK Kenaikan Pangkat', 'SK Jabatan', 'Sertifikat Diklat', 'KTP', 'Kartu Keluarga', 'NPWP', 'Karpeg', 'SKP', 'Lainnya'])],
            'nomor_dokumen' => ['nullable', 'string'], 'tanggal_terbit' => ['nullable', 'date'],
            'tanggal_kedaluwarsa' => ['nullable', 'date'], 'file_dokumen' => $this->aturanBerkas(),
            'keterangan' => ['nullable', 'string'],
        ]);
        if ($request->hasFile('file_dokumen')) {
            $data['file_dokumen'] = $this->simpanBerkas($request->file('file_dokumen'), 'dokumen-pegawai');
        }
        $pegawai->dokumen()->create($data);

        return back()->with('sukses', 'Dokumen berhasil diunggah.');
    }

    public function verifikasi(Request $request, DokumenPegawai $dokumen): RedirectResponse
    {
        $this->authorize('update', $dokumen);
        $dokumen->update(['sudah_diverifikasi' => true, 'diverifikasi_oleh' => $request->user()->name,
            'tanggal_verifikasi' => today()]);

        return back()->with('sukses', 'Dokumen '.$dokumen->jenis_dokumen.' telah diverifikasi.');
    }

    public function destroy(DokumenPegawai $dokumen): RedirectResponse
    {
        $this->authorize('delete', $dokumen);
        $dokumen->delete();

        return back()->with('sukses', 'Dokumen dipindahkan ke Data Terhapus.');
    }
}
