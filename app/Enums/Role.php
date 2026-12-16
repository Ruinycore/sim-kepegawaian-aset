<?php

namespace App\Enums;

/**
 * Peran pengguna. Hak akses tiap peran didefinisikan manual di Policy
 * dan Gate (lihat app/Policies dan AppServiceProvider) — sengaja tanpa
 * paket permission, supaya logika keamanannya terlihat dan bisa
 * dipertanggungjawabkan.
 */
enum Role: string
{
    case Admin = 'admin';
    case Hrd = 'hrd';
    case Manajer = 'manajer';
    case Pegawai = 'pegawai';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Hrd => 'HRD',
            self::Manajer => 'Manajer',
            self::Pegawai => 'Pegawai',
        };
    }
}
