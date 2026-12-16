<?php

namespace App\Policies;

use App\Models\Aset;
use App\Models\User;

/**
 * Matriks hak akses aset:
 *
 *  - admin   : semua aksi
 *  - manajer : lihat semua, tambah, ubah (tidak boleh hapus)
 *  - hrd     : lihat semua (read-only)
 *  - pegawai : hanya aset yang menjadi tanggung jawabnya
 */
class AsetPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // daftar difilter di controller untuk peran pegawai
    }

    public function view(User $user, Aset $aset): bool
    {
        return $user->isAdmin() || $user->isHrd() || $user->isManajer()
            || ($user->pegawai && $aset->pegawai_id === $user->pegawai->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManajer();
    }

    public function update(User $user, Aset $aset): bool
    {
        return $user->isAdmin() || $user->isManajer();
    }

    public function delete(User $user, Aset $aset): bool
    {
        return $user->isAdmin();
    }
}
