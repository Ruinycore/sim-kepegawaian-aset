<?php

namespace App\Enums;

/** Enam peran aplikasi sesuai spesifikasi instansi pemerintah. */
enum Role: string
{
    case Superadmin = 'Superadmin';
    case AdminKepegawaian = 'Admin Kepegawaian';
    case AdminAset = 'Admin Aset';
    case PimpinanUnit = 'Pimpinan Unit';
    case Operator = 'Operator';
    case Pegawai = 'Pegawai';

    public function label(): string
    {
        return $this->value;
    }
}
