<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pegawai extends Model
{
    use HasFactory, SoftDeletes;

    /** Usia pensiun bawaan (tahun). */
    public const USIA_PENSIUN = 58;

    protected $fillable = [
        'user_id', 'nip', 'nama', 'email', 'telepon', 'jabatan',
        'departemen', 'tanggal_lahir', 'tanggal_masuk', 'status', 'foto',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function asetDipegang(): HasMany
    {
        return $this->hasMany(Aset::class, 'pegawai_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(PeminjamanAset::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        return $query->when($kata, fn (Builder $q) => $q->where(
            fn (Builder $w) => $w->where('nama', 'like', "%{$kata}%")
                ->orWhere('nip', 'like', "%{$kata}%")
                ->orWhere('jabatan', 'like', "%{$kata}%")
                ->orWhere('departemen', 'like', "%{$kata}%")
        ));
    }

    /** Masa kerja dalam teks, mis. "5 tahun 3 bulan". */
    public function masaKerja(): string
    {
        $selisih = $this->tanggal_masuk->diff(Carbon::today());

        return trim(($selisih->y ? "{$selisih->y} tahun " : '')."{$selisih->m} bulan");
    }

    public function umur(): int
    {
        return $this->tanggal_lahir->age;
    }

    public function tanggalPensiun(): Carbon
    {
        return $this->tanggal_lahir->copy()->addYears(self::USIA_PENSIUN);
    }

    /** Sisa masa kerja sampai pensiun, dalam teks. */
    public function sisaMasaKerja(): string
    {
        $pensiun = $this->tanggalPensiun();

        if ($pensiun->isPast()) {
            return 'sudah melewati usia pensiun';
        }

        $selisih = Carbon::today()->diff($pensiun);

        return trim(($selisih->y ? "{$selisih->y} tahun " : '')."{$selisih->m} bulan lagi");
    }
}
