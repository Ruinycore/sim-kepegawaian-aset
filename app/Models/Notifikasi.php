<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    protected $table = 'notifikasis';

    protected $fillable = ['user_id', 'judul', 'pesan', 'tautan', 'dibaca_pada'];

    protected function casts(): array
    {
        return ['dibaca_pada' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Kirim notifikasi ke pengguna terkait pegawai (bila punya akun). */
    public static function kePegawai(?int $pegawaiId, string $judul, string $pesan, ?string $tautan = null): void
    {
        $user = $pegawaiId ? User::where('pegawai_id', $pegawaiId)->first() : null;
        if ($user) {
            self::create(['user_id' => $user->id, 'judul' => $judul, 'pesan' => $pesan, 'tautan' => $tautan]);
        }
    }

    public static function kePeran(string $peran, string $judul, string $pesan, ?string $tautan = null): void
    {
        User::where('peran_aplikasi', $peran)->where('akun_aktif', true)->each(
            fn (User $u) => self::create(['user_id' => $u->id, 'judul' => $judul, 'pesan' => $pesan, 'tautan' => $tautan])
        );
    }
}
