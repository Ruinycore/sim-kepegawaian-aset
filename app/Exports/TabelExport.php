<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Ekspor tabel generik (judul kolom + baris) untuk semua modul/laporan. */
class TabelExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function __construct(private array $judul, private array $baris) {}

    public function headings(): array
    {
        return $this->judul;
    }

    public function array(): array
    {
        return $this->baris;
    }
}
