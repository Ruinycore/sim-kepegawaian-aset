<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jabatan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['kode_jabatan', 'nama_jabatan', 'jenis_jabatan', 'eselon', 'tunjangan_jabatan', 'kuota_formasi', 'deskripsi_tugas'];

    protected function casts(): array
    {
        return ['tunjangan_jabatan' => 'decimal:2', 'kuota_formasi' => 'integer'];
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'jabatan_id');
    }

    public function jumlahTerisi(): int
    {
        return $this->pegawai()->where('status_aktif', 'Aktif')->count();
    }

    public function sisaFormasi(): int
    {
        return $this->kuota_formasi - $this->jumlahTerisi();
    }
}
