<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RiwayatMutasi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'riwayat_mutasis';

    protected $fillable = ['pegawai_id', 'jenis_mutasi', 'unit_asal_id', 'unit_tujuan_id', 'jabatan_asal_id',
        'jabatan_tujuan_id', 'golongan_asal', 'golongan_tujuan', 'tmt', 'nomor_sk', 'tanggal_sk', 'file_sk', 'alasan',
        'status_pengajuan', 'diajukan_oleh', 'tanggal_pengajuan', 'disetujui_pimpinan_oleh',
        'tanggal_persetujuan_pimpinan', 'disetujui_kepegawaian_oleh', 'tanggal_persetujuan_kepegawaian', 'catatan_penolakan'];

    protected function casts(): array
    {
        return ['tmt' => 'date', 'tanggal_sk' => 'date', 'tanggal_pengajuan' => 'date',
            'tanggal_persetujuan_pimpinan' => 'date', 'tanggal_persetujuan_kepegawaian' => 'date'];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function unitAsal(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_asal_id');
    }

    public function unitTujuan(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_tujuan_id');
    }

    public function jabatanAsal(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_asal_id');
    }

    public function jabatanTujuan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'jabatan_tujuan_id');
    }

    public function scopeTerlihatOleh(Builder $q, User $u): Builder
    {
        return match (true) {
            $u->isSuperadmin(), $u->isAdminKepegawaian() => $q,
            $u->isPimpinanUnit(), $u->isOperator() => $q->whereHas('pegawai', fn (Builder $w) => $w->whereIn('unit_kerja_id', $u->unitIds())),
            default => $q->where('pegawai_id', $u->pegawai_id ?? 0),
        };
    }
}
