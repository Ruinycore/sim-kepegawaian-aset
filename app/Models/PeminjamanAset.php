<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeminjamanAset extends Model
{
    use HasFactory;

    protected $table = 'peminjaman_asets';

    protected $fillable = [
        'aset_id', 'pegawai_id', 'tanggal_pinjam', 'tanggal_kembali_rencana',
        'tanggal_kembali', 'kondisi_saat_pinjam', 'kondisi_saat_kembali',
        'status', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'tanggal_kembali_rencana' => 'date',
            'tanggal_kembali' => 'date',
        ];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'dipinjam');
    }

    public function getTerlambatAttribute(): bool
    {
        return $this->status === 'dipinjam'
            && $this->tanggal_kembali_rencana
            && $this->tanggal_kembali_rencana->lt(Carbon::today());
    }
}
