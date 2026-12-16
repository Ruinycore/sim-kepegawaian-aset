<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PemeliharaanAset extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pemeliharaan_asets';

    protected $fillable = ['aset_id', 'jenis_pemeliharaan', 'tanggal_mulai', 'tanggal_selesai', 'deskripsi_kerusakan',
        'tindakan_perbaikan', 'nama_vendor', 'biaya', 'sumber_dana', 'status_pemeliharaan', 'file_bukti', 'dilaporkan_oleh_id'];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date', 'biaya' => 'decimal:2'];
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'aset_id');
    }

    public function dilaporkanOleh(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'dilaporkan_oleh_id');
    }
}
