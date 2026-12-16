<?php

namespace App\Policies;

use App\Models\UnitKerja;
use App\Models\User;

class UnitKerjaPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, UnitKerja $m): bool
    {
        return true;
    }

    public function create(User $u): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function update(User $u, UnitKerja $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function delete(User $u, UnitKerja $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function restore(User $u, UnitKerja $m): bool
    {
        return $u->isSuperadmin();
    }
}
