<?php

namespace App\Policies;

use App\Models\Aset;
use App\Models\User;

class AsetPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, Aset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset() || $u->isAdminKepegawaian() || $m->status_aset === 'Tersedia' || $m->penanggung_jawab_id === $u->pegawai_id || $u->bisaLihatUnit($m->unit_kerja_id);
    }

    public function create(User $u): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset() || $u->isOperator();
    }

    public function update(User $u, Aset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset() || ($u->isOperator() && $u->bisaLihatUnit($m->unit_kerja_id));
    }

    public function delete(User $u, Aset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset();
    }

    public function restore(User $u, Aset $m): bool
    {
        return $u->isSuperadmin();
    }
}
