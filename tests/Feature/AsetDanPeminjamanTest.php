<?php

use App\Models\Aset;
use App\Models\Pegawai;
use App\Models\PeminjamanAset;
use App\Models\User;
use Carbon\Carbon;

it('menghitung penyusutan garis lurus dengan presisi bcmath', function () {
    $aset = Aset::factory()->create([
        'harga_perolehan' => 12_000_000,
        'nilai_residu' => 0,
        'masa_manfaat_tahun' => 4, // 48 bulan -> 250.000/bulan
        'tanggal_perolehan' => Carbon::today()->subMonths(12),
    ]);

    expect($aset->penyusutanPerBulan())->toBe('250000.00')
        ->and($aset->akumulasiPenyusutan())->toBe('3000000.00')
        ->and($aset->nilaiBuku())->toBe('9000000.00')
        ->and($aset->persenMasaManfaatTerpakai())->toBe(25.0);
});

it('nilai buku tidak turun di bawah nilai residu', function () {
    $aset = Aset::factory()->create([
        'harga_perolehan' => 10_000_000,
        'nilai_residu' => 1_000_000,
        'masa_manfaat_tahun' => 2,
        'tanggal_perolehan' => Carbon::today()->subYears(10),
    ]);

    expect($aset->nilaiBuku())->toBe('1000000.00');
});

it('peminjaman mengubah status aset dan pengembalian memulihkannya', function () {
    $manajer = User::factory()->create(['role' => 'manajer']);
    $aset = Aset::factory()->create(['status' => 'tersedia']);
    $pegawai = Pegawai::factory()->create();

    $this->actingAs($manajer)->post('/peminjaman', [
        'aset_id' => $aset->id,
        'pegawai_id' => $pegawai->id,
        'tanggal_pinjam' => now()->format('Y-m-d'),
        'tanggal_kembali_rencana' => now()->addDays(7)->format('Y-m-d'),
        'kondisi_saat_pinjam' => 'baik',
    ])->assertRedirect(route('peminjaman.index'));

    expect($aset->fresh()->status)->toBe('dipakai')
        ->and($aset->fresh()->pegawai_id)->toBe($pegawai->id);

    // Aset yang sedang dipakai tidak bisa dipinjam lagi.
    $this->actingAs($manajer)->post('/peminjaman', [
        'aset_id' => $aset->id,
        'pegawai_id' => $pegawai->id,
        'tanggal_pinjam' => now()->format('Y-m-d'),
        'kondisi_saat_pinjam' => 'baik',
    ])->assertStatus(422);

    $pinjam = PeminjamanAset::first();
    $this->actingAs($manajer)->post("/peminjaman/{$pinjam->id}/kembalikan", [
        'kondisi_saat_kembali' => 'rusak_ringan',
    ])->assertRedirect(route('peminjaman.index'));

    expect($aset->fresh()->status)->toBe('tersedia')
        ->and($aset->fresh()->kondisi)->toBe('rusak_ringan')
        ->and($pinjam->fresh()->status)->toBe('dikembalikan');
});

it('ekspor excel dan laporan pdf bisa diunduh peran yang berhak', function () {
    Pegawai::factory()->count(3)->create();
    Aset::factory()->count(3)->create();
    $hrd = User::factory()->create(['role' => 'hrd']);

    $this->actingAs($hrd)->get('/pegawai/export-excel')->assertOk();
    $this->actingAs($hrd)->get('/aset/export-excel')->assertOk();
    $this->actingAs($hrd)->get('/aset/laporan-pdf')->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $pegawaiUser = User::factory()->create(['role' => 'pegawai']);
    $this->actingAs($pegawaiUser)->get('/pegawai/export-excel')->assertForbidden();
});

it('label QR aset bisa dibuka', function () {
    $aset = Aset::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get("/aset/{$aset->id}/label")
        ->assertOk()->assertSee($aset->kode_aset);
});

it('API sanctum: token login lalu akses data, tanpa token ditolak', function () {
    Pegawai::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);

    $this->getJson('/api/pegawai')->assertUnauthorized();

    $token = $this->postJson('/api/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('token');

    $this->withToken($token)->getJson('/api/pegawai')->assertOk();
    $this->withToken($token)->getJson('/api/aset')->assertOk();
});
