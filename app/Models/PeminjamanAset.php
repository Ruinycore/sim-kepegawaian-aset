<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PeminjamanAset extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'peminjaman_asets';

    protected $fillable = ['aset_id', 'peminjam_id', 'tanggal_pinjam', 'tanggal_rencana_kembali', 'tanggal_kembali_aktual',
        'keperluan', 'kondisi_saat_pinjam', 'kondisi_saat_kembali', 'status_peminjaman', 'disetujui_oleh',
        'tanggal_persetujuan', 'catatan'];

    protected function casts(): array
    {
        return ['tanggal_pinjam' => 'date', 'tanggal_rencana_kembali' => 'date', 'tanggal_kembali_aktual' => 'date', 'tanggal_persetujuan' => 'date'];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'peminjam_id');
    }

    public function getTerlambatAttribute(): bool
    {
        return in_array($this->status_peminjaman, ['Dipinjam', 'Terlambat'], true)
            && $this->tanggal_rencana_kembali->lt(Carbon::today());
    }

    public function scopeTerlihatOleh(Builder $q, User $u): Builder
    {
        return match (true) {
            $u->isSuperadmin(), $u->isAdminAset(), $u->isAdminKepegawaian() => $q,
            $u->isPimpinanUnit(), $u->isOperator() => $q->whereHas('aset', fn (Builder $w) => $w->whereIn('unit_kerja_id', $u->unitIds())),
            default => $q->where('peminjam_id', $u->pegawai_id ?? 0),
        };
    }
}
