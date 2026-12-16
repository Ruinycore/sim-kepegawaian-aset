<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DokumenPegawai extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'dokumen_pegawais';

    protected $fillable = ['pegawai_id', 'jenis_dokumen', 'nomor_dokumen', 'tanggal_terbit', 'tanggal_kedaluwarsa',
        'file_dokumen', 'sudah_diverifikasi', 'diverifikasi_oleh', 'tanggal_verifikasi', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal_terbit' => 'date', 'tanggal_kedaluwarsa' => 'date', 'tanggal_verifikasi' => 'date', 'sudah_diverifikasi' => 'boolean'];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function kedaluwarsaDalamHari(int $hari): bool
    {
        return $this->tanggal_kedaluwarsa
            && $this->tanggal_kedaluwarsa->between(Carbon::today(), Carbon::today()->addDays($hari));
    }

    public function sudahKedaluwarsa(): bool
    {
        return $this->tanggal_kedaluwarsa && $this->tanggal_kedaluwarsa->lt(Carbon::today());
    }
}
