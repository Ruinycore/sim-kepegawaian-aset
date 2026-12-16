<?php

namespace App\Exports;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PegawaiExport implements FromQuery, WithHeadings, WithMapping
{
    public function query(): Builder
    {
        // FromQuery: data diambil per chunk, aman untuk ribuan baris.
        return Pegawai::query()->orderBy('nama');
    }

    public function headings(): array
    {
        return ['NIP', 'Nama', 'Email', 'Telepon', 'Jabatan', 'Departemen',
            'Tanggal Lahir', 'Tanggal Masuk', 'Masa Kerja', 'Status'];
    }

    public function map($pegawai): array
    {
        return [
            $pegawai->nip,
            $pegawai->nama,
            $pegawai->email,
            $pegawai->telepon,
            $pegawai->jabatan,
            $pegawai->departemen,
            $pegawai->tanggal_lahir->format('Y-m-d'),
            $pegawai->tanggal_masuk->format('Y-m-d'),
            $pegawai->masaKerja(),
            $pegawai->status,
        ];
    }
}
