<?php

namespace App\Policies;

use App\Models\Pegawai;
use App\Models\User;

/**
 * Matriks hak akses data pegawai (ditulis manual, tanpa paket permission):
 *
 *  - admin   : semua aksi
 *  - hrd     : lihat semua, tambah, ubah (tidak boleh hapus)
 *  - manajer : lihat semua (read-only)
 *  - pegawai : hanya melihat data dirinya sendiri
 */
class PegawaiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isHrd() || $user->isManajer();
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        return $user->isAdmin() || $user->isHrd() || $user->isManajer()
            || $pegawai->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isHrd();
    }

    public function update(User $user, Pegawai $pegawai): bool
    {
        return $user->isAdmin() || $user->isHrd();
    }

    public function delete(User $user, Pegawai $pegawai): bool
    {
        return $user->isAdmin();
    }
}
