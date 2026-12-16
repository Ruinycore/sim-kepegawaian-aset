<?php

use App\Models\Aset;
use App\Models\Jabatan;
use App\Models\KategoriAset;
use App\Models\Pegawai;
use App\Models\PemeliharaanAset;
use App\Models\PeminjamanAset;

test('masa kerja dan tanggal pensiun dihitung otomatis 58 dan 60 tahun', function () {
    ['bagA' => $bagA] = strukturDasar();
    $pelaksana = Jabatan::factory()->create(['jenis_jabatan' => 'Pelaksana', 'eselon' => 'Non-Eselon']);
    $p = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $pelaksana->id,
        'tanggal_lahir' => '1990-01-15', 'tmt_cpns' => now()->subYears(10)->subMonths(3)->toDateString()]);
    expect($p->tanggal_pensiun->format('Y-m-d'))->toBe('2048-01-15')
        ->and($p->masa_kerja_tahun)->toBe(10)->and($p->masa_kerja_bulan)->toBe(3);

    $direktur = Jabatan::factory()->create(['jenis_jabatan' => 'Struktural', 'eselon' => 'II.a']);
    $d = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $direktur->id,
        'tanggal_lahir' => '1967-03-12']);
    expect($d->tanggal_pensiun->format('Y-m-d'))->toBe('2027-03-12');
});

test('validasi NIP 18 digit unik dan tanggal lahir tidak masa depan', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $admin = buatPengguna('Admin Kepegawaian', $bagA);
    $data = ['nip' => '123', 'nama_lengkap' => 'Uji', 'tanggal_lahir' => now()->addDay()->toDateString(),
        'unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id,
        'status_kepegawaian' => 'PNS', 'status_aktif' => 'Aktif'];
    $this->actingAs($admin)->post('/pegawai', $data)->assertSessionHasErrors(['nip', 'tanggal_lahir']);
});

test('penyusutan garis lurus sesuai rumus spesifikasi', function () {
    ['bagA' => $bagA] = strukturDasar();
    $kategori = KategoriAset::factory()->create(['umur_ekonomis_tahun' => 5, 'metode_penyusutan' => 'Garis Lurus']);
    $aset = Aset::factory()->create(['kategori_id' => $kategori->id, 'unit_kerja_id' => $bagA->id,
        'nilai_perolehan' => 10000000, 'tahun_perolehan' => (int) date('Y') - 3]);
    // 10jt - (10jt/5 * 3) = 4jt
    expect($aset->penyusutanPerTahun())->toBe('2000000.00')
        ->and($aset->hitungNilaiBuku())->toBe('4000000.00')
        ->and($aset->nilai_buku)->toBe('4000000.00')
        ->and($aset->sisaUmurEkonomis())->toBe(2);
    $tua = Aset::factory()->create(['kategori_id' => $kategori->id, 'unit_kerja_id' => $bagA->id,
        'nilai_perolehan' => 10000000, 'tahun_perolehan' => (int) date('Y') - 9]);
    expect($tua->hitungNilaiBuku())->toBe('0.00');
});

test('alur peminjaman: ajukan, setujui, kembali rusak membuat pemeliharaan', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $aset = Aset::factory()->create(['unit_kerja_id' => $bagA->id, 'status_aset' => 'Tersedia', 'kondisi' => 'Baik']);
    $userPegawai = buatPengguna('Pegawai', $bagA, $pegawai);
    $adminAset = buatPengguna('Admin Aset', $bagA);

    $this->actingAs($userPegawai)->post('/peminjaman', [
        'aset_id' => $aset->id, 'peminjam_id' => $pegawai->id,
        'tanggal_pinjam' => today()->toDateString(),
        'tanggal_rencana_kembali' => today()->addDays(3)->toDateString(),
        'keperluan' => 'Rapat', 'kondisi_saat_pinjam' => 'Baik',
    ])->assertRedirect('/peminjaman');
    $pinjam = PeminjamanAset::first();
    expect($pinjam->status_peminjaman)->toBe('Diajukan');

    $this->actingAs($adminAset)->post('/peminjaman/'.$pinjam->id.'/setujui')->assertRedirect();
    expect($pinjam->fresh()->status_peminjaman)->toBe('Dipinjam')
        ->and($aset->fresh()->status_aset)->toBe('Dipinjam');

    $this->actingAs($adminAset)->post('/peminjaman/'.$pinjam->id.'/kembalikan',
        ['kondisi_saat_kembali' => 'Rusak Ringan'])->assertRedirect();
    expect($pinjam->fresh()->status_peminjaman)->toBe('Dikembalikan')
        ->and($aset->fresh()->status_aset)->toBe('Tersedia')
        ->and(PemeliharaanAset::where('aset_id', $aset->id)->count())->toBe(1);
});

test('pemeliharaan sedang dikerjakan dan selesai menyinkronkan status aset', function () {
    ['bagA' => $bagA] = strukturDasar();
    $aset = Aset::factory()->create(['unit_kerja_id' => $bagA->id, 'status_aset' => 'Tersedia']);
    $adminAset = buatPengguna('Admin Aset', $bagA);
    $this->actingAs($adminAset)->post('/pemeliharaan', [
        'aset_id' => $aset->id, 'jenis_pemeliharaan' => 'Korektif', 'sumber_dana' => 'APBN',
        'status_pemeliharaan' => 'Sedang Dikerjakan', 'tanggal_mulai' => today()->toDateString(),
    ])->assertRedirect();
    expect($aset->fresh()->status_aset)->toBe('Dalam Perbaikan');
    $p = PemeliharaanAset::first();
    $this->actingAs($adminAset)->put('/pemeliharaan/'.$p->id, [
        'aset_id' => $aset->id, 'jenis_pemeliharaan' => 'Korektif', 'sumber_dana' => 'APBN',
        'status_pemeliharaan' => 'Selesai', 'tanggal_selesai' => today()->toDateString(),
    ])->assertRedirect();
    expect($aset->fresh()->status_aset)->toBe('Tersedia');
});

test('ekspor excel pegawai dan aset serta label QR dapat diunduh', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $aset = Aset::factory()->create(['unit_kerja_id' => $bagA->id, 'kode_aset' => 'BMN-UJI-1']);
    $super = buatPengguna('Superadmin');
    $this->actingAs($super)->get('/pegawai/export-excel')->assertOk();
    $this->actingAs($super)->get('/aset/export-excel')->assertOk();
    $this->actingAs($super)->get('/aset/laporan-pdf')->assertOk();
    $this->actingAs($super)->get('/aset/'.$aset->id.'/label')->assertOk()->assertSee('BMN-UJI-1');
});

test('penghapusan lunak dan pemulihan dari data terhapus', function () {
    ['bagA' => $bagA, 'jabatan' => $jabatan] = strukturDasar();
    $pegawai = Pegawai::factory()->create(['unit_kerja_id' => $bagA->id, 'jabatan_id' => $jabatan->id]);
    $super = buatPengguna('Superadmin');
    $this->actingAs($super)->delete('/pegawai/'.$pegawai->id)->assertRedirect('/pegawai');
    expect(Pegawai::count())->toBe(0)->and(Pegawai::onlyTrashed()->count())->toBe(1);
    $this->actingAs($super)->post('/data-terhapus/pegawai/'.$pegawai->id.'/pulihkan')->assertRedirect();
    expect(Pegawai::count())->toBe(1);
});
