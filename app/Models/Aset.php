<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Aset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'kode_aset', 'nama', 'kategori', 'merek', 'nomor_seri',
        'tanggal_perolehan', 'harga_perolehan', 'masa_manfaat_tahun',
        'nilai_residu', 'kondisi', 'status', 'lokasi', 'pegawai_id', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_perolehan' => 'date',
            'harga_perolehan' => 'decimal:2',
            'nilai_residu' => 'decimal:2',
            'masa_manfaat_tahun' => 'integer',
        ];
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(PeminjamanAset::class);
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        return $query->when($kata, fn (Builder $q) => $q->where(
            fn (Builder $w) => $w->where('nama', 'like', "%{$kata}%")
                ->orWhere('kode_aset', 'like', "%{$kata}%")
                ->orWhere('kategori', 'like', "%{$kata}%")
                ->orWhere('merek', 'like', "%{$kata}%")
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Penyusutan garis lurus (straight line)
    |--------------------------------------------------------------------------
    | Semua perhitungan uang memakai bcmath dengan skala 2 supaya tidak ada
    | galat floating point pada nilai rupiah.
    */

    /** Penyusutan per bulan = (harga - residu) / (masa manfaat x 12). */
    public function penyusutanPerBulan(): string
    {
        $bulan = max(1, $this->masa_manfaat_tahun * 12);

        return bcdiv(
            bcsub((string) $this->harga_perolehan, (string) $this->nilai_residu, 2),
            (string) $bulan,
            2
        );
    }

    /** Umur aset dalam bulan penuh sejak tanggal perolehan. */
    public function umurBulan(?Carbon $perTanggal = null): int
    {
        $perTanggal ??= Carbon::today();

        return max(0, (int) $this->tanggal_perolehan->diffInMonths($perTanggal));
    }

    /** Akumulasi penyusutan sampai tanggal tertentu (tidak melebihi nilai yang disusutkan). */
    public function akumulasiPenyusutan(?Carbon $perTanggal = null): string
    {
        $maksimum = bcsub((string) $this->harga_perolehan, (string) $this->nilai_residu, 2);
        $akumulasi = bcmul($this->penyusutanPerBulan(), (string) $this->umurBulan($perTanggal), 2);

        return bccomp($akumulasi, $maksimum, 2) > 0 ? $maksimum : $akumulasi;
    }

    /** Nilai buku = harga perolehan - akumulasi penyusutan. */
    public function nilaiBuku(?Carbon $perTanggal = null): string
    {
        return bcsub((string) $this->harga_perolehan, $this->akumulasiPenyusutan($perTanggal), 2);
    }

    /** Persentase masa manfaat yang sudah terpakai (0-100). */
    public function persenMasaManfaatTerpakai(?Carbon $perTanggal = null): float
    {
        $totalBulan = max(1, $this->masa_manfaat_tahun * 12);

        return min(100.0, round($this->umurBulan($perTanggal) / $totalBulan * 100, 1));
    }
}
