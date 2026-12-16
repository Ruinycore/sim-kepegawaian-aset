<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UnitKerja extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'unit_kerjas';

    protected $fillable = ['kode_unit', 'nama_unit', 'parent_unit_id', 'tipe_unit', 'kepala_unit_id', 'lokasi', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_unit_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_unit_id')->orderBy('nama_unit');
    }

    public function kepalaUnit(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'kepala_unit_id');
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'unit_kerja_id');
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class, 'unit_kerja_id');
    }

    /** ID unit ini beserta seluruh sub-unit di bawahnya. */
    public static function idBesertaTurunan(?int $id): array
    {
        if (! $id) {
            return [];
        }
        $semua = self::withTrashed()->get(['id', 'parent_unit_id']);
        $hasil = [$id];
        $antre = [$id];
        while ($antre) {
            $induk = array_pop($antre);
            foreach ($semua->where('parent_unit_id', $induk) as $anak) {
                $hasil[] = $anak->id;
                $antre[] = $anak->id;
            }
        }

        return $hasil;
    }
}
