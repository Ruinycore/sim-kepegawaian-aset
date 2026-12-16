<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PengajuanCuti extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pengajuan_cutis';

    public const KUOTA_TAHUNAN = 12;

    protected $fillable = ['pegawai_id', 'jenis_cuti', 'tanggal_mulai', 'tanggal_selesai', 'jumlah_hari_kerja', 'alasan',
        'alamat_selama_cuti', 'kontak_darurat', 'file_pendukung', 'sisa_cuti_sebelum', 'sisa_cuti_sesudah',
        'status_pengajuan', 'pejabat_penyetuju', 'tanggal_persetujuan', 'catatan'];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date', 'tanggal_persetujuan' => 'date'];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /** Hari kerja Senin-Jumat, inklusif kedua ujung. */
    public static function hitungHariKerja(Carbon $mulai, Carbon $selesai): int
    {
        $hari = 0;
        for ($d = $mulai->copy(); $d->lte($selesai); $d->addDay()) {
            if (! $d->isWeekend()) {
                $hari++;
            }
        }

        return $hari;
    }

    /** Sisa kuota cuti tahunan tahun berjalan. */
    public static function sisaKuota(int $pegawaiId, ?int $tahun = null): int
    {
        $tahun ??= (int) date('Y');
        $terpakai = self::where('pegawai_id', $pegawaiId)
            ->where('jenis_cuti', 'Cuti Tahunan')
            ->where('status_pengajuan', 'Disetujui Kepegawaian')
            ->whereYear('tanggal_mulai', $tahun)
            ->sum('jumlah_hari_kerja');

        return self::KUOTA_TAHUNAN - (int) $terpakai;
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
