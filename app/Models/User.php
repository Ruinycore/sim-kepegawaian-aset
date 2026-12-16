<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'peran_aplikasi', 'unit_kerja_id', 'pegawai_id', 'akun_aktif', 'terakhir_akses_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'peran_aplikasi' => Role::class,
            'akun_aktif' => 'boolean', 'terakhir_akses_at' => 'datetime'];
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    public function isSuperadmin(): bool
    {
        return $this->peran_aplikasi === Role::Superadmin;
    }

    public function isAdminKepegawaian(): bool
    {
        return $this->peran_aplikasi === Role::AdminKepegawaian;
    }

    public function isAdminAset(): bool
    {
        return $this->peran_aplikasi === Role::AdminAset;
    }

    public function isPimpinanUnit(): bool
    {
        return $this->peran_aplikasi === Role::PimpinanUnit;
    }

    public function isOperator(): bool
    {
        return $this->peran_aplikasi === Role::Operator;
    }

    public function isPegawai(): bool
    {
        return $this->peran_aplikasi === Role::Pegawai;
    }

    /** Unit pengguna beserta seluruh sub-unit di bawahnya. */
    public function unitIds(): array
    {
        return UnitKerja::idBesertaTurunan($this->unit_kerja_id);
    }

    public function bisaLihatUnit(?int $unitId): bool
    {
        if ($this->isSuperadmin() || $this->isAdminKepegawaian() || $this->isAdminAset()) {
            return true;
        }
        // Pegawai biasa tidak mendapat akses berbasis unit (hanya data dirinya).
        if ($this->isPegawai()) {
            return false;
        }

        return $unitId !== null && in_array($unitId, $this->unitIds(), true);
    }
}
