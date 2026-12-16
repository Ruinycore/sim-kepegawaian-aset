<?php

namespace App\Policies;

use App\Models\PemeliharaanAset;
use App\Models\User;

class PemeliharaanAsetPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, PemeliharaanAset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset() || $u->isAdminKepegawaian() || $u->bisaLihatUnit($m->aset?->unit_kerja_id);
    }

    public function create(User $u): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset() || $u->isOperator() || $u->isPegawai();
    }

    public function update(User $u, PemeliharaanAset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset() || $u->isOperator();
    }

    public function delete(User $u, PemeliharaanAset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset();
    }

    public function restore(User $u, PemeliharaanAset $m): bool
    {
        return $u->isSuperadmin();
    }
}
