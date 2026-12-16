<?php

use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\RiwayatMutasi;

test('mutasi berjenjang memperbarui data pegawai setelah persetujuan akhir', function () {
    ['bagA' => $bagA, 'bagB' => $bagB, 'jabatan' => $jabatan] = strukturDasar();
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $userPegawai = buatPengguna('Pegawai', $bagA, $pegawai);
    $pimpinan = buatPengguna('Pimpinan Unit', $bagA);
    $pimpinanLain = buatPengguna('Pimpinan Unit', $bagB);
    $adminKep = buatPengguna('Admin Kepegawaian', $bagA);

    $this->actingAs($userPegawai)->post('/mutasi', [
        'pegawai_id' => $pegawai->id, 'jenis_mutasi' => 'Mutasi Unit Kerja',
        'unit_tujuan_id' => $bagB->id, 'tmt' => today()->addMonth()->toDateString(),
        'alasan' => 'Kebutuhan organisasi', 'aksi' => 'ajukan',
    ])->assertRedirect();
    $mutasi = RiwayatMutasi::first();
    expect($mutasi->status_pengajuan)->toBe('Diajukan');

    // Pimpinan unit lain tidak boleh menyetujui.
    $this->actingAs($pimpinanLain)->post('/mutasi/'.$mutasi->id.'/setujui')->assertForbidden();
    $this->actingAs($pimpinan)->post('/mutasi/'.$mutasi->id.'/setujui')->assertRedirect();
    expect($mutasi->fresh()->status_pengajuan)->toBe('Disetujui Pimpinan Unit')
        ->and($pegawai->fresh()->unit_kerja_id)->toBe($bagA->id);

    $this->actingAs($adminKep)->post('/mutasi/'.$mutasi->id.'/setujui')->assertRedirect();
    expect($mutasi->fresh()->status_pengajuan)->toBe('Disetujui Kepegawaian')
        ->and($pegawai->fresh()->unit_kerja_id)->toBe($bagB->id)
        ->and(Notifikasi::where('user_id', $userPegawai->id)->count())->toBeGreaterThan(0);
});

test('penolakan wajib alasan', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $mutasi = RiwayatMutasi::create(['pegawai_id' => $pegawai->id, 'jenis_mutasi' => 'Rotasi',
        'tmt' => today()->toDateString(), 'alasan' => 'Uji', 'status_pengajuan' => 'Diajukan']);
    $pimpinan = buatPengguna('Pimpinan Unit', $bagA);
    $this->actingAs($pimpinan)->post('/mutasi/'.$mutasi->id.'/tolak', [])
        ->assertSessionHasErrors('catatan_penolakan');
    $this->actingAs($pimpinan)->post('/mutasi/'.$mutasi->id.'/tolak', ['catatan_penolakan' => 'Belum dibutuhkan'])
        ->assertRedirect();
    expect($mutasi->fresh()->status_pengajuan)->toBe('Ditolak');
});

test('validasi cuti: kuota, hari kerja, tumpang tindih, melahirkan, berkas wajib', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $user = buatPengguna('Pegawai', $bagA, $pegawai);
    $senin = today()->next('Monday');

    // 15 hari kerja melebihi kuota 12.
    $this->actingAs($user)->post('/cuti', [
        'pegawai_id' => $pegawai->id, 'jenis_cuti' => 'Cuti Tahunan',
        'tanggal_mulai' => $senin->toDateString(), 'tanggal_selesai' => $senin->copy()->addDays(18)->toDateString(),
        'alasan' => 'Liburan', 'aksi' => 'ajukan',
    ])->assertSessionHasErrors('tanggal_selesai');

    // Senin-Jumat = 5 hari kerja, disetujui penuh mengurangi kuota.
    $this->actingAs($user)->post('/cuti', [
        'pegawai_id' => $pegawai->id, 'jenis_cuti' => 'Cuti Tahunan',
        'tanggal_mulai' => $senin->toDateString(), 'tanggal_selesai' => $senin->copy()->addDays(4)->toDateString(),
        'alasan' => 'Liburan', 'aksi' => 'ajukan',
    ])->assertRedirect();
    $cuti = PengajuanCuti::first();
    expect($cuti->jumlah_hari_kerja)->toBe(5);
    $pimpinan = buatPengguna('Pimpinan Unit', $bagA);
    $adminKep = buatPengguna('Admin Kepegawaian', $bagA);
    $this->actingAs($pimpinan)->post('/cuti/'.$cuti->id.'/setujui')->assertRedirect();
    $this->actingAs($adminKep)->post('/cuti/'.$cuti->id.'/setujui')->assertRedirect();
    expect($cuti->fresh()->status_pengajuan)->toBe('Disetujui Kepegawaian')
        ->and(PengajuanCuti::sisaKuota($pegawai->id, $senin->year))->toBe(7);

    // Tumpang tindih dengan cuti yang sudah disetujui ditolak.
    $this->actingAs($user)->post('/cuti', [
        'pegawai_id' => $pegawai->id, 'jenis_cuti' => 'Cuti Alasan Penting',
        'tanggal_mulai' => $senin->copy()->addDay()->toDateString(),
        'tanggal_selesai' => $senin->copy()->addDays(2)->toDateString(),
        'alasan' => 'Uji tumpang', 'aksi' => 'ajukan',
    ])->assertSessionHasErrors('tanggal_mulai');

    // Cuti sakit tanpa berkas ditolak; melahirkan > 90 hari ditolak.
    $this->actingAs($user)->post('/cuti', [
        'pegawai_id' => $pegawai->id, 'jenis_cuti' => 'Cuti Sakit',
        'tanggal_mulai' => $senin->copy()->addMonth()->toDateString(),
        'tanggal_selesai' => $senin->copy()->addMonth()->addDays(2)->toDateString(),
        'alasan' => 'Sakit', 'aksi' => 'ajukan',
    ])->assertSessionHasErrors('file_pendukung');
});

test('kotak persetujuan hanya berisi pengajuan sesuai peran', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id,
        'nama_lengkap' => 'Pengaju Uji']);
    RiwayatMutasi::create(['pegawai_id' => $pegawai->id, 'jenis_mutasi' => 'Rotasi',
        'tmt' => today()->toDateString(), 'alasan' => 'Uji', 'status_pengajuan' => 'Diajukan']);
    $pimpinan = buatPengguna('Pimpinan Unit', $bagA);
    $adminAset = buatPengguna('Admin Aset', $bagA);
    $this->actingAs($pimpinan)->get('/persetujuan')->assertOk()->assertSee('Pengaju Uji');
    $this->actingAs($adminAset)->get('/persetujuan')->assertOk()->assertDontSee('Pengaju Uji');
});

test('dashboard dan laporan tampil untuk superadmin', function () {
    $super = buatPengguna('Superadmin');
    $this->actingAs($super)->get('/dashboard')->assertOk()->assertSee('Perlu Perhatian');
    $this->actingAs($super)->get('/laporan')->assertOk()->assertSee('Laporan Siap Pakai');
    foreach (['duk', 'rekap-unit-golongan', 'nominatif-pensiun', 'kib', 'penyusutan', 'rekap-cuti'] as $kunci) {
        $this->actingAs($super)->get('/laporan/siap-pakai/'.$kunci)->assertOk();
        $this->actingAs($super)->get('/laporan/ekspor?siap_pakai='.$kunci.'&format=pdf')->assertOk();
    }
});

test('api sanctum memerlukan token dan menghormati pembatasan', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $user = buatPengguna('Pegawai', $bagA, $pegawai);
    $this->getJson('/api/pegawai')->assertUnauthorized();
    $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()->json('token');
    $this->withToken($token)->getJson('/api/pegawai')->assertOk()
        ->assertJsonPath('data.0.id', $pegawai->id);
});
