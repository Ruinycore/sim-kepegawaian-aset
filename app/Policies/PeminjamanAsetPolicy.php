<?php

namespace App\Policies;

use App\Models\PeminjamanAset;
use App\Models\User;

class PeminjamanAsetPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, PeminjamanAset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset() || $u->isAdminKepegawaian() || $m->peminjam_id === $u->pegawai_id || $u->bisaLihatUnit($m->aset?->unit_kerja_id);
    }

    public function create(User $u): bool
    {
        return true;
    }

    public function update(User $u, PeminjamanAset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset() || $m->peminjam_id === $u->pegawai_id;
    }

    public function delete(User $u, PeminjamanAset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset();
    }

    public function restore(User $u, PeminjamanAset $m): bool
    {
        return $u->isSuperadmin();
    }
}
