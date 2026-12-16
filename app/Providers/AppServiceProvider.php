<?php

namespace App\Providers;

use App\Models\Aset;
use App\Models\Pegawai;
use App\Models\PeminjamanAset;
use App\Models\User;
use App\Observers\AuditObserver;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Format tanggal Indonesia di seluruh aplikasi.
        Carbon::setLocale(config('app.locale'));
        Paginator::useTailwind();

        /*
        |--------------------------------------------------------------------------
        | Gate manual (pengganti paket permission)
        |--------------------------------------------------------------------------
        | Kemampuan yang tidak terikat satu model tertentu didefinisikan di sini.
        | Kemampuan per-model ada di app/Policies.
        */
        Gate::define('lihat-audit-log', fn (User $user) => $user->isAdmin());
        Gate::define('ekspor-data', fn (User $user) => $user->isAdmin() || $user->isHrd() || $user->isManajer());
        Gate::define('kelola-pengguna', fn (User $user) => $user->isAdmin());

        // Audit log manual: semua perubahan model inti tercatat.
        foreach ([Pegawai::class, Aset::class, PeminjamanAset::class, User::class] as $model) {
            $model::observe(AuditObserver::class);
        }
    }
}
