@extends('layouts.app')
@section('judul', 'Pengajuan Cuti')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<h1 class="mb-1 text-xl font-bold text-[#1e3a5f]">Pengajuan Cuti</h1>
<p class="mb-4 text-sm text-slate-600">Kuota Cuti Tahunan 12 hari kerja per tahun. Alur: Draft → Diajukan → Disetujui Atasan Langsung → Disetujui Kepegawaian.</p>
<div class="kartu mb-4 overflow-x-auto">
    <table class="tabel-padat w-full">
        <thead><tr><th>Pegawai</th><th>Jenis Cuti</th><th>Tanggal</th><th>Hari Kerja</th><th>Sisa Kuota</th><th>Status</th><th class="tanpa-cetak">Aksi</th></tr></thead>
        <tbody>
        @forelse ($cuti as $c)
            <tr>
                <td class="font-medium">{{ $c->pegawai?->nama_lengkap }}</td>
                <td>{{ $c->jenis_cuti }}</td>
                <td>{{ $f::tanggal($c->tanggal_mulai) }} – {{ $f::tanggal($c->tanggal_selesai) }}</td>
                <td>{{ $c->jumlah_hari_kerja }}</td>
                <td>{{ $c->sisa_cuti_sesudah !== null ? $c->sisa_cuti_sesudah.' hari' : ($c->sisa_cuti_sebelum !== null ? $c->sisa_cuti_sebelum.' hari (sebelum)' : '-') }}</td>
                <td>@include('partials.badge', ['status' => $c->status_pengajuan])
                    @if ($c->catatan)<span class="block text-xs text-red-600">{{ $c->catatan }}</span>@endif</td>
                <td class="tanpa-cetak whitespace-nowrap">
                    @if ($c->status_pengajuan === 'Draft')
                        <form method="POST" action="{{ route('cuti.ajukan', $c) }}" class="inline">@csrf
                            <button class="font-medium text-teal-700 hover:underline">Ajukan</button></form>
                    @endif
                    @if (in_array($c->status_pengajuan, ['Diajukan','Disetujui Atasan Langsung'], true))
                        <form method="POST" action="{{ route('cuti.setujui', $c) }}" class="inline">@csrf
                            <button class="font-medium text-teal-700 hover:underline">Setujui</button></form>
                        <form method="POST" action="{{ route('cuti.tolak', $c) }}" class="ml-2 inline"
                              onsubmit="const a=prompt('Alasan penolakan cuti {{ addslashes($c->pegawai?->nama_lengkap ?? '') }}:'); if(!a) return false; this.catatan.value=a;">
                            @csrf<input type="hidden" name="catatan">
                            <button class="font-medium text-red-700 hover:underline">Tolak</button></form>
                    @endif
                </td>
            </tr>
        @empty<tr><td colspan="7">@include('partials.kosong', ['judul' => 'Belum ada pengajuan cuti'])</td></tr>@endforelse
        </tbody>
    </table>
</div>
<div class="mb-4">{{ $cuti->links() }}</div>

<form method="POST" action="{{ route('cuti.store') }}" enctype="multipart/form-data"
      class="kartu tanpa-cetak grid grid-cols-1 gap-4 p-5 md:grid-cols-3">
    @csrf
    <h2 class="font-bold text-[#1e3a5f] md:col-span-3">Buat Pengajuan Cuti</h2>
    <div><label class="label">Pegawai *</label>
        <select name="pegawai_id" required class="input" @disabled(auth()->user()->isPegawai())>
            @foreach ($pegawai as $p)<option value="{{ $p->id }}" @selected(auth()->user()->pegawai_id == $p->id)>{{ $p->nama_lengkap }}</option>@endforeach</select>
        @if (auth()->user()->isPegawai())<input type="hidden" name="pegawai_id" value="{{ auth()->user()->pegawai_id }}">@endif</div>
    <div><label class="label">Jenis Cuti *</label>
        <select name="jenis_cuti" required class="input">
            @foreach (['Cuti Tahunan','Cuti Sakit','Cuti Melahirkan','Cuti Besar','Cuti Alasan Penting','Cuti di Luar Tanggungan Negara'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Berkas Pendukung (wajib Cuti Sakit/Melahirkan)</label>
        <input type="file" name="file_pendukung" accept=".pdf,.jpg,.jpeg,.png" class="input"></div>
    <div><label class="label">Tanggal Mulai *</label><input type="date" name="tanggal_mulai" required class="input"></div>
    <div><label class="label">Tanggal Selesai *</label><input type="date" name="tanggal_selesai" required class="input"></div>
    <div><label class="label">Kontak Darurat</label><input name="kontak_darurat" class="input"></div>
    <div class="md:col-span-3"><label class="label">Alamat Selama Cuti</label><input name="alamat_selama_cuti" class="input"></div>
    <div class="md:col-span-3"><label class="label">Alasan *</label><textarea name="alasan" required rows="2" class="input"></textarea></div>
    <p class="text-xs text-slate-500 md:col-span-3">Jumlah hari kerja dihitung otomatis (Sabtu–Minggu tidak dihitung). Cuti Melahirkan maks 90 hari kalender; Cuti Sakit &gt; 14 hari wajib surat dokter.</p>
    <div class="flex gap-2 md:col-span-3">
        <button name="aksi" value="ajukan" class="btn-aksen">Ajukan</button>
        <button name="aksi" value="draft" class="btn-netral">Simpan Draft</button>
    </div>
</form>
@endsection
