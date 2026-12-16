<?php

namespace App\Policies;

use App\Models\Pegawai;
use App\Models\User;

class PegawaiPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    } // daftar disaring scope terlihatOleh

    public function view(User $u, Pegawai $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || $u->isAdminAset() || $u->pegawai_id === $m->id || $u->bisaLihatUnit($m->unit_kerja_id);
    }

    public function create(User $u): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || $u->isOperator();
    }

    public function update(User $u, Pegawai $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || ($u->isOperator() && $u->bisaLihatUnit($m->unit_kerja_id)) || $u->pegawai_id === $m->id;
    }

    public function delete(User $u, Pegawai $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function restore(User $u, Pegawai $m): bool
    {
        return $u->isSuperadmin();
    }
}
