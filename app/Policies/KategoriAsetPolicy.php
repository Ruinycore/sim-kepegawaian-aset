<?php

namespace App\Policies;

use App\Models\KategoriAset;
use App\Models\User;

class KategoriAsetPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, KategoriAset $m): bool
    {
        return true;
    }

    public function create(User $u): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset();
    }

    public function update(User $u, KategoriAset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset();
    }

    public function delete(User $u, KategoriAset $m): bool
    {
        return $u->isSuperadmin() || $u->isAdminAset();
    }

    public function restore(User $u, KategoriAset $m): bool
    {
        return $u->isSuperadmin();
    }
}
