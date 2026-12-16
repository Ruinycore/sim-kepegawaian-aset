@extends('layouts.app')
@section('judul', 'Riwayat Mutasi')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<h1 class="mb-1 text-xl font-bold text-[#1e3a5f]">Mutasi dan Riwayat Kepegawaian</h1>
<p class="mb-4 text-sm text-slate-600">Alur: Draft → Diajukan → Disetujui Pimpinan Unit → Disetujui Kepegawaian → data pegawai diperbarui sejak TMT.</p>
<div class="kartu mb-4 overflow-x-auto">
    <table class="tabel-padat w-full">
        <thead><tr><th>Pegawai</th><th>Jenis</th><th>Asal → Tujuan</th><th>TMT</th><th>Status</th><th class="tanpa-cetak">Aksi</th></tr></thead>
        <tbody>
        @forelse ($mutasi as $m)
            <tr>
                <td class="font-medium">{{ $m->pegawai?->nama_lengkap }}</td>
                <td>{{ $m->jenis_mutasi }}</td>
                <td class="text-xs">{{ $m->unitAsal?->nama_unit ?? '-' }} → {{ $m->unitTujuan?->nama_unit ?? '-' }}
                    @if ($m->jabatanTujuan)<br>{{ $m->jabatanAsal?->nama_jabatan }} → {{ $m->jabatanTujuan->nama_jabatan }}@endif
                    @if ($m->golongan_tujuan)<br>Golongan {{ $m->golongan_asal }} → {{ $m->golongan_tujuan }}@endif</td>
                <td>{{ $f::tanggal($m->tmt) }}</td>
                <td>@include('partials.badge', ['status' => $m->status_pengajuan])
                    @if ($m->catatan_penolakan)<span class="block text-xs text-red-600">{{ $m->catatan_penolakan }}</span>@endif</td>
                <td class="tanpa-cetak whitespace-nowrap">
                    @if ($m->status_pengajuan === 'Draft')
                        <form method="POST" action="{{ route('mutasi.ajukan', $m) }}" class="inline">@csrf
                            <button class="font-medium text-teal-700 hover:underline">Ajukan</button></form>
                    @endif
                    @if (in_array($m->status_pengajuan, ['Diajukan','Disetujui Pimpinan Unit'], true))
                        <form method="POST" action="{{ route('mutasi.setujui', $m) }}" class="inline">@csrf
                            <button class="font-medium text-teal-700 hover:underline">Setujui</button></form>
                        <form method="POST" action="{{ route('mutasi.tolak', $m) }}" class="ml-2 inline"
                              onsubmit="const a=prompt('Alasan penolakan mutasi {{ addslashes($m->pegawai?->nama_lengkap ?? '') }}:'); if(!a) return false; this.catatan_penolakan.value=a;">
                            @csrf<input type="hidden" name="catatan_penolakan">
                            <button class="font-medium text-red-700 hover:underline">Tolak</button></form>
                    @endif
                </td>
            </tr>
        @empty<tr><td colspan="6">@include('partials.kosong', ['judul' => 'Belum ada pengajuan mutasi'])</td></tr>@endforelse
        </tbody>
    </table>
</div>
<div class="mb-4">{{ $mutasi->links() }}</div>

<form method="POST" action="{{ route('mutasi.store') }}" enctype="multipart/form-data"
      class="kartu tanpa-cetak grid grid-cols-1 gap-4 p-5 md:grid-cols-3">
    @csrf
    <h2 class="font-bold text-[#1e3a5f] md:col-span-3">Buat Pengajuan Mutasi</h2>
    <div><label class="label">Pegawai *</label>
        <select name="pegawai_id" required class="input" @disabled(auth()->user()->isPegawai())>
            @foreach ($pegawai as $p)<option value="{{ $p->id }}" @selected(auth()->user()->pegawai_id == $p->id)>{{ $p->nama_lengkap }}</option>@endforeach</select>
        @if (auth()->user()->isPegawai())<input type="hidden" name="pegawai_id" value="{{ auth()->user()->pegawai_id }}">@endif</div>
    <div><label class="label">Jenis Mutasi *</label>
        <select name="jenis_mutasi" required class="input">
            @foreach (['Mutasi Unit Kerja','Promosi Jabatan','Demosi','Rotasi','Kenaikan Pangkat','Kenaikan Gaji Berkala','Pensiun'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">TMT *</label><input type="date" name="tmt" required class="input"></div>
    <div><label class="label">Unit Tujuan</label>
        <select name="unit_tujuan_id" class="input"><option value="">— Tetap —</option>
            @foreach ($unitKerja as $u)<option value="{{ $u->id }}">{{ $u->nama_unit }}</option>@endforeach</select></div>
    <div><label class="label">Jabatan Tujuan</label>
        <select name="jabatan_tujuan_id" class="input"><option value="">— Tetap —</option>
            @foreach ($jabatan as $j)<option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>@endforeach</select></div>
    <div><label class="label">Golongan Tujuan</label>
        <select name="golongan_tujuan" class="input"><option value="">— Tetap —</option>
            @foreach (['I/a','I/b','I/c','I/d','II/a','II/b','II/c','II/d','III/a','III/b','III/c','III/d','IV/a','IV/b','IV/c','IV/d','IV/e'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Nomor SK</label><input name="nomor_sk" class="input"></div>
    <div><label class="label">Tanggal SK</label><input type="date" name="tanggal_sk" class="input"></div>
    <div><label class="label">Berkas SK (PDF/JPG/PNG, maks 5 MB)</label><input type="file" name="file_sk" accept=".pdf,.jpg,.jpeg,.png" class="input"></div>
    <div class="md:col-span-3"><label class="label">Alasan *</label><textarea name="alasan" required rows="2" class="input"></textarea></div>
    <div class="flex gap-2 md:col-span-3">
        <button name="aksi" value="ajukan" class="btn-aksen">Ajukan</button>
        <button name="aksi" value="draft" class="btn-netral">Simpan Draft</button>
    </div>
</form>
@endsection
