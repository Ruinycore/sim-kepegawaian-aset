<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/** Log audit manual (Prompt 6). Baris tidak pernah diubah. */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'email_pengguna', 'nama_pengguna', 'peran', 'aksi', 'nama_entitas',
        'id_record', 'ringkasan_record', 'data_sebelum', 'data_sesudah', 'waktu', 'ip_address'];

    protected function casts(): array
    {
        return ['waktu' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function catat(string $aksi, string $entitas, mixed $id = null, ?string $ringkasan = null,
        mixed $sebelum = null, mixed $sesudah = null): void
    {
        $u = Auth::user();
        self::create([
            'user_id' => $u?->id,
            'email_pengguna' => $u?->email,
            'nama_pengguna' => $u?->name ?? 'Sistem',
            'peran' => $u?->peran_aplikasi?->value,
            'aksi' => $aksi,
            'nama_entitas' => $entitas,
            'id_record' => $id !== null ? (string) $id : null,
            'ringkasan_record' => $ringkasan ? mb_substr($ringkasan, 0, 255) : null,
            'data_sebelum' => $sebelum !== null ? json_encode($sebelum, JSON_UNESCAPED_UNICODE) : null,
            'data_sesudah' => $sesudah !== null ? json_encode($sesudah, JSON_UNESCAPED_UNICODE) : null,
            'waktu' => now(),
            'ip_address' => request()?->ip(),
        ]);
    }
}
