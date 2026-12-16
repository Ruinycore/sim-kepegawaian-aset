<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Audit log manual berbasis Model Observer (pengganti paket activitylog).
 *
 * Setiap perubahan pada model yang diawasi dicatat: siapa, aksi apa,
 * data lama vs data baru (hanya kolom yang berubah), IP, dan user agent.
 * Kolom sensitif tidak pernah ikut tercatat.
 */
class AuditObserver
{
    /** Kolom yang tidak boleh masuk audit log. */
    private const SENSITIF = ['password', 'remember_token'];

    public function created(Model $model): void
    {
        $this->catat('dibuat', $model, null, $this->bersihkan($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $berubah = array_keys($model->getChanges());
        $berubah = array_diff($berubah, ['updated_at']);

        if ($berubah === []) {
            return;
        }

        $lama = [];
        $baru = [];
        foreach ($berubah as $kolom) {
            if (in_array($kolom, self::SENSITIF, true)) {
                continue;
            }
            $lama[$kolom] = $model->getOriginal($kolom);
            $baru[$kolom] = $model->getAttribute($kolom);
        }

        if ($baru !== []) {
            $this->catat('diubah', $model, $lama, $baru);
        }
    }

    public function deleted(Model $model): void
    {
        $this->catat('dihapus', $model, $this->bersihkan($model->getAttributes()), null);
    }

    private function catat(string $aksi, Model $model, ?array $lama, ?array $baru): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'model_type' => $model::class,
            'model_id' => $model->getKey(),
            'data_lama' => $lama,
            'data_baru' => $baru,
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }

    private function bersihkan(array $atribut): array
    {
        return array_diff_key($atribut, array_flip(self::SENSITIF));
    }
}
