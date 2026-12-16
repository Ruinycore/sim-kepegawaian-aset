<?php

namespace App\Support;

use Carbon\Carbon;

/** Format tampilan Indonesia: Rupiah, tanggal, badge status. */
class Format
{
    public static function rupiah(mixed $nilai): string
    {
        return 'Rp '.number_format((float) $nilai, 0, ',', '.');
    }

    public static function tanggal(mixed $tgl): string
    {
        return $tgl ? Carbon::parse($tgl)->translatedFormat('j F Y') : '-';
    }

    public static function tanggalWaktu(mixed $tgl): string
    {
        return $tgl ? Carbon::parse($tgl)->translatedFormat('j F Y H.i').' WIB' : '-';
    }

    public static function kelasBadge(?string $status): string
    {
        return match ($status) {
            'Aktif','Baik','Tersedia','Disetujui','Disetujui Kepegawaian','Dikembalikan','Selesai' => 'bg-emerald-100 text-emerald-800',
            'Cuti','Dipinjam','Digunakan','Diajukan','Dijadwalkan','Rusak Ringan','Tugas Belajar' => 'bg-amber-100 text-amber-800',
            'Rusak Berat','Ditolak','Terlambat','Hilang','Nonaktif','Dihapuskan','Dibatalkan' => 'bg-red-100 text-red-800',
            'Dalam Perbaikan','Sedang Dikerjakan','Disetujui Pimpinan Unit','Disetujui Atasan Langsung' => 'bg-sky-100 text-sky-800',
            default => 'bg-slate-100 text-slate-700',
        };
    }
}
