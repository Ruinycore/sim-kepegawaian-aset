<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak audit yang ditulis sendiri oleh AuditObserver (tanpa paket
 * activitylog). Baris audit tidak pernah diubah: hanya created_at.
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'aksi', 'model_type', 'model_id',
        'data_lama', 'data_baru', 'ip_address', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'data_lama' => 'array',
            'data_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Nama model yang ramah dibaca, mis. "Pegawai". */
    public function namaModel(): string
    {
        return class_basename($this->model_type);
    }
}
