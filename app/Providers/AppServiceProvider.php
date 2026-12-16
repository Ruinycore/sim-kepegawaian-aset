<?php

namespace App\Providers;

use App\Models\Aset;
use App\Models\DokumenPegawai;
use App\Models\Jabatan;
use App\Models\KategoriAset;
use App\Models\Pegawai;
use App\Models\PemeliharaanAset;
use App\Models\PeminjamanAset;
use App\Models\PengajuanCuti;
use App\Models\RiwayatMutasi;
use App\Models\UnitKerja;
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
        Carbon::setLocale(config('app.locale'));
        Paginator::useTailwind();

        /*
         * Gate manual (tanpa paket permission). Kemampuan per-model
         * ada di app/Policies; pembatasan data per unit ada di scope
         * terlihatOleh() tiap model.
         */
        Gate::define('lihat-audit-log', fn (User $u) => $u->isSuperadmin());
        Gate::define('kelola-pengguna', fn (User $u) => $u->isSuperadmin());
        Gate::define('ekspor-data', fn (User $u) => ! $u->isPegawai());
        Gate::define('lihat-data-sensitif', fn (User $u) => $u->isSuperadmin() || $u->isAdminKepegawaian());
        Gate::define('setujui-kepegawaian', fn (User $u) => $u->isSuperadmin() || $u->isAdminKepegawaian());
        Gate::define('setujui-aset', fn (User $u) => $u->isSuperadmin() || $u->isAdminAset());

        foreach ([UnitKerja::class, Jabatan::class, Pegawai::class, DokumenPegawai::class,
            KategoriAset::class, Aset::class, PeminjamanAset::class, PemeliharaanAset::class,
            RiwayatMutasi::class, PengajuanCuti::class, User::class] as $model) {
            $model::observe(AuditObserver::class);
        }
    }
}
