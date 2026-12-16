<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit log manual. Ubah: hanya field yang berubah.
 * Field sensitif tidak pernah dicatat nilainya.
 */
class AuditObserver
{
    private const SENSITIF = ['password', 'remember_token', 'nik', 'npwp', 'nomor_rekening'];

    private function ringkasan(Model $m): string
    {
        foreach (['nama_lengkap', 'nama_aset', 'nama_unit', 'nama_jabatan', 'nama_kategori', 'name', 'kode_aset', 'nip'] as $f) {
            if (! empty($m->{$f})) {
                return (string) $m->{$f};
            }
        }

        return class_basename($m).' #'.$m->getKey();
    }

    private function saring(array $data): array
    {
        foreach (self::SENSITIF as $f) {
            if (array_key_exists($f, $data)) {
                $data[$f] = '••••';
            }
        }

        return $data;
    }

    public function created(Model $m): void
    {
        AuditLog::catat('Buat', class_basename($m), $m->getKey(), $this->ringkasan($m), null, $this->saring($m->getAttributes()));
    }

    public function updated(Model $m): void
    {
        $berubah = array_diff_key($m->getChanges(), array_flip(['updated_at']));
        if (! $berubah) {
            return;
        }
        $sebelum = array_intersect_key($m->getOriginal(), $berubah);
        AuditLog::catat('Ubah', class_basename($m), $m->getKey(), $this->ringkasan($m),
            $this->saring($sebelum), $this->saring($berubah));
    }

    public function deleted(Model $m): void
    {
        AuditLog::catat('Hapus', class_basename($m), $m->getKey(), $this->ringkasan($m), $this->saring($m->getAttributes()), null);
    }

    public function restored(Model $m): void
    {
        AuditLog::catat('Ubah', class_basename($m), $m->getKey(), 'Dipulihkan: '.$this->ringkasan($m), null, ['dipulihkan' => true]);
    }
}
