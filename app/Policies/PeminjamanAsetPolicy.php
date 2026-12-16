<?php

namespace App\Policies;

use App\Models\PeminjamanAset;
use App\Models\User;

/**
 * Peminjaman aset dikelola admin dan manajer; HRD boleh melihat.
 */
class PeminjamanAsetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManajer() || $user->isHrd();
    }

    public function view(User $user, PeminjamanAset $peminjaman): bool
    {
        return $this->viewAny($user)
            || ($user->pegawai && $peminjaman->pegawai_id === $user->pegawai->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManajer();
    }

    public function update(User $user, PeminjamanAset $peminjaman): bool
    {
        return $user->isAdmin() || $user->isManajer();
    }

    public function delete(User $user, PeminjamanAset $peminjaman): bool
    {
        return $user->isAdmin();
    }
}
