<?php

namespace App\Policies;

use App\Models\RiwayatMutasi;
use App\Models\User;

class RiwayatMutasiPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, RiwayatMutasi $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || $m->pegawai_id === $u->pegawai_id || $u->bisaLihatUnit($m->pegawai?->unit_kerja_id);
    }

    public function create(User $u): bool
    {
        return true;
    }

    public function update(User $u, RiwayatMutasi $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian() || $m->pegawai_id === $u->pegawai_id;
    }

    public function delete(User $u, RiwayatMutasi $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function restore(User $u, RiwayatMutasi $m): bool
    {
        return $u->isSuperadmin();
    }
}
