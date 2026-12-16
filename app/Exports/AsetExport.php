<?php

namespace App\Exports;

use App\Models\Aset;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AsetExport implements FromQuery, WithHeadings, WithMapping
{
    public function query(): Builder
    {
        return Aset::query()->with('penanggungJawab:id,nama')->orderBy('kode_aset');
    }

    public function headings(): array
    {
        return ['Kode Aset', 'Nama', 'Kategori', 'Merek', 'Tanggal Perolehan',
            'Harga Perolehan', 'Masa Manfaat (tahun)', 'Akumulasi Penyusutan',
            'Nilai Buku', 'Kondisi', 'Status', 'Lokasi', 'Penanggung Jawab'];
    }

    public function map($aset): array
    {
        return [
            $aset->kode_aset,
            $aset->nama,
            $aset->kategori,
            $aset->merek,
            $aset->tanggal_perolehan->format('Y-m-d'),
            (float) $aset->harga_perolehan,
            $aset->masa_manfaat_tahun,
            (float) $aset->akumulasiPenyusutan(),
            (float) $aset->nilaiBuku(),
            $aset->kondisi,
            $aset->status,
            $aset->lokasi,
            $aset->penanggungJawab?->nama,
        ];
    }
}
