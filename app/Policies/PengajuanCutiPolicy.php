<?php

namespace App\Policies;

use App\Models\PengajuanCuti;
use App\Models\User;

class PengajuanCutiPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, PengajuanCuti $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || $m->pegawai_id === $u->pegawai_id || $u->bisaLihatUnit($m->pegawai?->unit_kerja_id);
    }

    public function create(User $u): bool
    {
        return true;
    }

    public function update(User $u, PengajuanCuti $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || $m->pegawai_id === $u->pegawai_id;
    }

    public function delete(User $u, PengajuanCuti $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function restore(User $u, PengajuanCuti $m): bool
    {
        return $u->isSuperadmin();
    }
}
