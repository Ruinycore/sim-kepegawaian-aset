<?php

use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\Pegawai;
use App\Models\User;

function pengguna(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

it('mengalihkan tamu ke halaman login', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/pegawai')->assertRedirect('/login');
});

it('bisa login dengan akun aktif dan ditolak bila kata sandi salah', function () {
    $admin = pengguna('admin');

    $this->post('/login', ['email' => $admin->email, 'password' => 'salah'])
        ->assertSessionHasErrors('email');

    $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');
});

it('menolak login akun nonaktif', function () {
    $user = User::factory()->create(['role' => 'pegawai', 'is_active' => false]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('pegawai tidak bisa melihat daftar pegawai, hrd bisa', function () {
    Pegawai::factory()->create();

    $this->actingAs(pengguna('pegawai'))->get('/pegawai')->assertForbidden();
    $this->actingAs(pengguna('hrd'))->get('/pegawai')->assertOk();
    $this->actingAs(pengguna('manajer'))->get('/pegawai')->assertOk();
});

it('hanya admin dan hrd yang bisa menambah pegawai, hanya admin yang bisa menghapus', function () {
    $pegawai = Pegawai::factory()->create();

    $this->actingAs(pengguna('manajer'))->get('/pegawai/create')->assertForbidden();
    $this->actingAs(pengguna('hrd'))->get('/pegawai/create')->assertOk();
    $this->actingAs(pengguna('hrd'))->delete("/pegawai/{$pegawai->id}")->assertForbidden();
    $this->actingAs(pengguna('admin'))->delete("/pegawai/{$pegawai->id}")
        ->assertRedirect(route('pegawai.index'));
    $this->assertSoftDeleted($pegawai);
});

it('pegawai hanya melihat aset tanggung jawabnya', function () {
    $user = pengguna('pegawai');
    $diri = Pegawai::factory()->create(['user_id' => $user->id]);
    $milikSendiri = Aset::factory()->create(['pegawai_id' => $diri->id, 'status' => 'dipakai']);
    $milikOrang = Aset::factory()->create();

    $this->actingAs($user)->get('/aset')
        ->assertOk()
        ->assertSee($milikSendiri->kode_aset)
        ->assertDontSee($milikOrang->kode_aset);

    $this->actingAs($user)->get("/aset/{$milikOrang->id}")->assertForbidden();
});

it('audit log hanya untuk admin dan mencatat perubahan', function () {
    $admin = pengguna('admin');
    $pegawai = Pegawai::factory()->create(['nama' => 'Nama Lama']);

    $this->actingAs($admin)->put("/pegawai/{$pegawai->id}", [
        'nip' => $pegawai->nip,
        'nama' => 'Nama Baru',
        'email' => $pegawai->email,
        'jabatan' => $pegawai->jabatan,
        'departemen' => $pegawai->departemen,
        'tanggal_lahir' => $pegawai->tanggal_lahir->format('Y-m-d'),
        'tanggal_masuk' => $pegawai->tanggal_masuk->format('Y-m-d'),
        'status' => 'aktif',
    ])->assertRedirect();

    $log = AuditLog::where('aksi', 'diubah')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->data_lama['nama'])->toBe('Nama Lama')
        ->and($log->data_baru['nama'])->toBe('Nama Baru');

    $this->actingAs(pengguna('hrd'))->get('/audit-log')->assertForbidden();
    $this->actingAs($admin)->get('/audit-log')->assertOk()->assertSee('Nama Baru');
});

it('kata sandi tidak pernah masuk audit log', function () {
    $user = pengguna('admin');
    $user->update(['password' => 'kata-sandi-baru-yang-kuat']);

    $semua = AuditLog::all()->map(fn ($l) => json_encode([$l->data_lama, $l->data_baru]))->implode(' ');
    expect($semua)->not->toContain('kata-sandi-baru')
        ->and($semua)->not->toContain('$2y$');
});
