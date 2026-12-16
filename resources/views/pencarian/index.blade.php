@extends('layouts.app')
@section('judul', 'Pencarian Global')
@section('konten')
<h1 class="mb-1 text-xl font-bold text-[#1e3a5f]">Pencarian Global</h1>
<p class="mb-4 text-sm text-slate-600">Hasil untuk kata kunci: <strong>{{ $kata ?: '—' }}</strong></p>
<div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="kartu p-5">
        <h2 class="mb-3 font-bold text-[#1e3a5f]">Pegawai ({{ $pegawai->count() }})</h2>
        @forelse ($pegawai as $p)
            <a href="{{ route('pegawai.show', $p) }}" class="block border-b border-slate-100 py-2 text-sm hover:text-teal-700">
                <span class="font-medium">{{ $p->nama_dengan_gelar }}</span>
                <span class="block font-mono text-xs text-slate-400">NIP {{ $p->nip }}</span></a>
        @empty<p class="text-sm text-slate-400">Tidak ditemukan.</p>@endforelse
    </div>
    <div class="kartu p-5">
        <h2 class="mb-3 font-bold text-[#1e3a5f]">Aset ({{ $aset->count() }})</h2>
        @forelse ($aset as $a)
            <a href="{{ route('aset.show', $a) }}" class="block border-b border-slate-100 py-2 text-sm hover:text-teal-700">
                <span class="font-medium">{{ $a->nama_aset }}</span>
                <span class="block font-mono text-xs text-slate-400">{{ $a->kode_aset }}</span></a>
        @empty<p class="text-sm text-slate-400">Tidak ditemukan.</p>@endforelse
    </div>
    <div class="kartu p-5">
        <h2 class="mb-3 font-bold text-[#1e3a5f]">Pengajuan Mutasi ({{ $mutasi->count() }})</h2>
        @forelse ($mutasi as $m)
            <p class="border-b border-slate-100 py-2 text-sm">{{ $m->jenis_mutasi }} — {{ $m->pegawai?->nama_lengkap }}
                @include('partials.badge', ['status' => $m->status_pengajuan])</p>
        @empty<p class="text-sm text-slate-400">Tidak ditemukan.</p>@endforelse
    </div>
    <div class="kartu p-5">
        <h2 class="mb-3 font-bold text-[#1e3a5f]">Pengajuan Cuti ({{ $cuti->count() }})</h2>
        @forelse ($cuti as $c)
            <p class="border-b border-slate-100 py-2 text-sm">{{ $c->jenis_cuti }} — {{ $c->pegawai?->nama_lengkap }}
                @include('partials.badge', ['status' => $c->status_pengajuan])</p>
        @empty<p class="text-sm text-slate-400">Tidak ditemukan.</p>@endforelse
    </div>
</div>
@endsection
