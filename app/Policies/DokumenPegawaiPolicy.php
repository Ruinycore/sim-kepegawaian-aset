<?php

namespace App\Policies;

use App\Models\DokumenPegawai;
use App\Models\User;

class DokumenPegawaiPolicy
{
    public function viewAny(User $u): bool
    {
        return ! $u->isPegawai();
    }

    public function view(User $u, DokumenPegawai $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || $m->pegawai_id === $u->pegawai_id || $u->bisaLihatUnit($m->pegawai?->unit_kerja_id);
    }

    public function create(User $u): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || $u->isOperator() || $u->pegawai_id === request()->integer('pegawai_id');
    }

    public function update(User $u, DokumenPegawai $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function delete(User $u, DokumenPegawai $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function restore(User $u, DokumenPegawai $m): bool
    {
        return $u->isSuperadmin();
    }
}
