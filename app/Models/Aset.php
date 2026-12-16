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

    protected $fillable = ['kode_aset', 'nomor_registrasi', 'nama_aset', 'kategori_id', 'merk', 'tipe_model', 'nomor_seri',
        'tahun_perolehan', 'tanggal_perolehan', 'sumber_dana', 'nilai_perolehan', 'nilai_buku', 'kondisi', 'status_aset',
        'unit_kerja_id', 'lokasi_detail', 'penanggung_jawab_id', 'foto_aset', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal_perolehan' => 'date', 'nilai_perolehan' => 'decimal:2', 'nilai_buku' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(function (Aset $a) {
            if ($a->tanggal_perolehan && ! $a->tahun_perolehan) {
                $a->tahun_perolehan = Carbon::parse($a->tanggal_perolehan)->year;
            }
            $a->nilai_buku = $a->hitungNilaiBuku();
        });
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'penanggung_jawab_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(PeminjamanAset::class, 'aset_id');
    }

    public function pemeliharaan(): HasMany
    {
        return $this->hasMany(PemeliharaanAset::class, 'aset_id');
    }

    /*
     * Penyusutan garis lurus sesuai spesifikasi:
     * penyusutan_per_tahun = nilai_perolehan / umur_ekonomis_tahun
     * umur_terpakai = tahun sekarang - tahun_perolehan
     * nilai_buku = maksimum(nilai_perolehan - penyusutan_per_tahun*umur_terpakai, 0)
     * Dihitung bcmath agar presisi rupiah.
     */
    public function penyusutanPerTahun(): string
    {
        $kat = $this->relationLoaded('kategori') ? $this->kategori : KategoriAset::find($this->kategori_id);
        if (! $kat || $kat->metode_penyusutan === 'Tanpa Penyusutan' || $kat->umur_ekonomis_tahun < 1) {
            return '0.00';
        }
        if ($kat->metode_penyusutan === 'Saldo Menurun') {
            // Saldo menurun ganda atas nilai buku awal tahun berjalan (disederhanakan per tahun).
            return bcdiv(bcmul((string) $this->nilai_perolehan, '2', 2), (string) $kat->umur_ekonomis_tahun, 2);
        }

        return bcdiv((string) $this->nilai_perolehan, (string) $kat->umur_ekonomis_tahun, 2);
    }

    public function umurTerpakai(?int $tahun = null): int
    {
        return max(0, ($tahun ?? (int) date('Y')) - (int) ($this->tahun_perolehan ?: date('Y')));
    }

    public function akumulasiPenyusutan(?int $tahun = null): string
    {
        $ak = bcmul($this->penyusutanPerTahun(), (string) $this->umurTerpakai($tahun), 2);

        return bccomp($ak, (string) $this->nilai_perolehan, 2) > 0 ? (string) $this->nilai_perolehan : $ak;
    }

    public function hitungNilaiBuku(?int $tahun = null): string
    {
        $nb = bcsub((string) $this->nilai_perolehan, $this->akumulasiPenyusutan($tahun), 2);

        return bccomp($nb, '0', 2) < 0 ? '0.00' : $nb;
    }

    public function sisaUmurEkonomis(): int
    {
        $kat = $this->relationLoaded('kategori') ? $this->kategori : KategoriAset::find($this->kategori_id);

        return max(0, (int) ($kat?->umur_ekonomis_tahun ?? 0) - $this->umurTerpakai());
    }

    public function scopeCari(Builder $q, ?string $kata): Builder
    {
        return $q->when($kata, fn (Builder $w) => $w->where(fn (Builder $x) => $x
            ->where('nama_aset', 'like', "%{$kata}%")->orWhere('kode_aset', 'like', "%{$kata}%")
            ->orWhere('merk', 'like', "%{$kata}%")));
    }

    public function scopeTerlihatOleh(Builder $q, User $u): Builder
    {
        return match (true) {
            $u->isSuperadmin(), $u->isAdminAset(), $u->isAdminKepegawaian() => $q,
            $u->isPimpinanUnit(), $u->isOperator() => $q->whereIn('unit_kerja_id', $u->unitIds()),
            default => $q->where(fn (Builder $w) => $w->where('status_aset', 'Tersedia')
                ->orWhere('penanggung_jawab_id', $u->pegawai_id ?? 0)),
        };
    }
}
