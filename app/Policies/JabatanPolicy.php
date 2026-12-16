<?php

namespace App\Policies;

use App\Models\Jabatan;
use App\Models\User;

class JabatanPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, Jabatan $m): bool
    {
        return true;
    }

    public function create(User $u): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function update(User $u, Jabatan $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function delete(User $u, Jabatan $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminKepegawaian();
    }

    public function restore(User $u, Jabatan $m): bool
    {
        return $u->isSuperadmin();
    }
}
