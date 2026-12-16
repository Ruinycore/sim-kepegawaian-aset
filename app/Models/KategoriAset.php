<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KategoriAset extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kategori_asets';

    protected $fillable = ['kode_kategori', 'nama_kategori', 'kelompok_bmn', 'umur_ekonomis_tahun', 'metode_penyusutan'];

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class, 'kategori_id');
    }
}
