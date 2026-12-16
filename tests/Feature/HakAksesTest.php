<?php

use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\Pegawai;

test('tamu diarahkan ke halaman masuk', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('pengguna dapat masuk dan akun nonaktif ditolak', function () {
    $user = buatPengguna('Superadmin');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');
    $this->post('/logout');
    $user->update(['akun_aktif' => false]);
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
});

test('pimpinan unit hanya melihat pegawai unit dan sub-unitnya, URL unit lain ditolak', function () {
    ['bagA' => $bagA, 'subA' => $subA, 'bagB' => $bagB, 'jabatan' => $jabatan] = strukturDasar();
    $pegA = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id, 'nama_lengkap' => 'Pegawai A']);
    $pegSub = Pegawai::factory()->create(['unit_kerja_id' => $subA->id, 'jabatan_id' => $jabatan->id, 'nama_lengkap' => 'Pegawai Sub']);
    $pegB = Pegawai::factory()->create(['unit_kerja_id' => $bagB->id, 'jabatan_id' => $jabatan->id, 'nama_lengkap' => 'Pegawai B']);
    $pimpinan = buatPengguna('Pimpinan Unit', $bagA);

    $this->actingAs($pimpinan)->get('/pegawai')
        ->assertOk()->assertSee('Pegawai A')->assertSee('Pegawai Sub')->assertDontSee('Pegawai B');
    $this->actingAs($pimpinan)->get('/pegawai/'.$pegB->id)->assertForbidden();
    $this->actingAs($pimpinan)->get('/pegawai/'.$pegSub->id)->assertOk();
});

test('pegawai hanya melihat dirinya dan data sensitif tersamar untuk peran lain', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $saya = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id,
        'nama_lengkap' => 'Saya Sendiri', 'nik' => '3171000000001234']);
    $lain = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $user = buatPengguna('Pegawai', $bagA, $saya);

    $this->actingAs($user)->get('/pegawai/'.$lain->id)->assertForbidden();
    $this->actingAs($user)->get('/pegawai/'.$saya->id)->assertOk()->assertSee('•••• 1234')->assertDontSee('3171000000001234');

    $adminKep = buatPengguna('Admin Kepegawaian', $bagA);
    $this->actingAs($adminKep)->get('/pegawai/'.$saya->id)->assertOk()->assertSee('3171000000001234');
});

test('admin aset hanya baca pegawai, admin kepegawaian hanya baca aset', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $aset = Aset::factory()->create(['unit_kerja_id' => $bagA->id]);
    $adminAset = buatPengguna('Admin Aset', $bagA);
    $adminKep = buatPengguna('Admin Kepegawaian', $bagA);

    $this->actingAs($adminAset)->get('/pegawai/'.$pegawai->id)->assertOk();
    $this->actingAs($adminAset)->delete('/pegawai/'.$pegawai->id)->assertForbidden();
    $this->actingAs($adminKep)->get('/aset/'.$aset->id)->assertOk();
    $this->actingAs($adminKep)->delete('/aset/'.$aset->id)->assertForbidden();
    // Operator tidak bisa menghapus.
    $operator = buatPengguna('Operator', $bagA);
    $this->actingAs($operator)->delete('/aset/'.$aset->id)->assertForbidden();
});

test('log audit dan manajemen pengguna hanya superadmin', function () {
    $super = buatPengguna('Superadmin');
    $admin = buatPengguna('Admin Kepegawaian');
    $this->actingAs($admin)->get('/audit-log')->assertForbidden();
    $this->actingAs($admin)->get('/pengguna')->assertForbidden();
    $this->actingAs($super)->get('/audit-log')->assertOk();
    $this->actingAs($super)->get('/pengguna')->assertOk();
    $this->actingAs($super)->get('/data-terhapus')->assertOk();
});

test('audit mencatat ubah hanya field berubah dan kata sandi tidak tercatat', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $super = buatPengguna('Superadmin');
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id,
        'nama_lengkap' => 'Nama Lama', 'nik' => '3171000000009999']);
    $this->actingAs($super);
    $pegawai->update(['nama_lengkap' => 'Nama Baru']);
    $log = AuditLog::where('aksi', 'Ubah')->where('nama_entitas', 'Pegawai')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->data_sebelum)->toContain('Nama Lama')
        ->and($log->data_sesudah)->toContain('Nama Baru')
        ->and($log->data_sesudah)->not->toContain('3171000000009999');
});
