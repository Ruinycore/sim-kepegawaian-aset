<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\User;

/** Struktur dasar: Direktorat > Bagian A > Subbagian A1, dan Bagian B terpisah. */
function strukturDasar(): array
{
    $dir = UnitKerja::factory()->create(['nama_unit' => 'Direktorat']);
    $bagA = UnitKerja::factory()->create(['nama_unit' => 'Bagian A', 'parent_unit_id' => $dir->id]);
    $subA = UnitKerja::factory()->create(['nama_unit' => 'Subbagian A1', 'parent_unit_id' => $bagA->id]);
    $bagB = UnitKerja::factory()->create(['nama_unit' => 'Bagian B', 'parent_unit_id' => $dir->id]);
    $jabatan = Jabatan::factory()->create();

    return compact('dir', 'bagA', 'subA', 'bagB', 'jabatan');
}

function buatPengguna(string $peran, ?UnitKerja $unit = null, ?Pegawai $pegawai = null): User
{
    return User::factory()->create([
        'peran_aplikasi' => $peran,
        'unit_kerja_id' => $unit?->id,
        'pegawai_id' => $pegawai?->id,
    ]);
}
