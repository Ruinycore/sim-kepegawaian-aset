@extends('layouts.app')
@section('judul', 'Profil Saya')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Profil Saya</h1>
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="kartu h-fit p-5">
        <p class="text-lg font-bold text-[#1e3a5f]">{{ $user->name }}</p>
        <p class="text-sm text-slate-500">{{ $user->email }}</p>
        <div class="mt-2"><span class="badge bg-sky-100 text-sky-800">{{ $user->peran_aplikasi->value }}</span></div>
        <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Unit Kerja</dt><dd class="font-medium">{{ $user->unitKerja?->nama_unit ?? '-' }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Akses Terakhir</dt><dd>{{ $f::tanggalWaktu($user->terakhir_akses_at) }}</dd></div>
            @if ($pegawai)
                <div class="flex justify-between"><dt class="text-slate-500">NIP</dt><dd class="font-mono text-xs">{{ $pegawai->nip }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Jabatan</dt><dd class="font-medium">{{ $pegawai->jabatan?->nama_jabatan }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Sisa Cuti Tahunan</dt><dd class="font-medium">{{ $sisaCuti }} hari</dd></div>
            @endif
        </dl>
        @if ($pegawai)
            <a href="{{ route('pegawai.show', $pegawai) }}" class="btn-utama mt-4 w-full justify-center">Lihat Data Kepegawaian Saya</a>
        @endif
        <form method="POST" action="{{ route('profil.koreksi') }}" class="tanpa-cetak mt-4 space-y-2 border-t border-slate-100 pt-4">
            @csrf
            <label class="label">Ajukan Koreksi Data</label>
            <textarea name="pesan" required rows="3" class="input" placeholder="Jelaskan data yang perlu dikoreksi…"></textarea>
            <button class="btn-aksen w-full justify-center">Kirim ke Admin Kepegawaian</button>
        </form>
    </div>
    <div class="space-y-4 lg:col-span-2">
        <div class="kartu p-5">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-bold text-[#1e3a5f]">Notifikasi</h2>
                <form method="POST" action="{{ route('notifikasi.baca') }}">@csrf
                    <button class="text-xs font-medium text-teal-700 hover:underline">Tandai semua dibaca</button></form>
            </div>
            @forelse ($notifikasi as $n)
                <div class="border-b border-slate-100 py-2.5 text-sm {{ $n->dibaca_pada ? 'text-slate-500' : '' }}">
                    <p class="font-semibold">{{ $n->judul }} @unless ($n->dibaca_pada)<span class="badge bg-red-100 text-red-800">Baru</span>@endunless</p>
                    <p>{{ $n->pesan }}</p>
                    <p class="text-xs text-slate-400">{{ $f::tanggalWaktu($n->created_at) }}
                        @if ($n->tautan)· <a href="{{ $n->tautan }}" class="text-teal-700 hover:underline">Buka</a>@endif</p>
                </div>
            @empty<p class="text-sm text-slate-400">Belum ada notifikasi.</p>@endforelse
        </div>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="kartu p-5">
                <h2 class="mb-3 font-bold text-[#1e3a5f]">Riwayat Pengajuan Mutasi</h2>
                @forelse ($mutasi as $m)
                    <p class="border-b border-slate-100 py-2 text-sm">{{ $m->jenis_mutasi }}
                        @include('partials.badge', ['status' => $m->status_pengajuan])
                        <span class="block text-xs text-slate-400">TMT {{ $f::tanggal($m->tmt) }}</span></p>
                @empty<p class="text-sm text-slate-400">Belum ada pengajuan.</p>@endforelse
            </div>
            <div class="kartu p-5">
                <h2 class="mb-3 font-bold text-[#1e3a5f]">Riwayat Pengajuan Cuti</h2>
                @forelse ($cuti as $c)
                    <p class="border-b border-slate-100 py-2 text-sm">{{ $c->jenis_cuti }} ({{ $c->jumlah_hari_kerja }} hari kerja)
                        @include('partials.badge', ['status' => $c->status_pengajuan])
                        <span class="block text-xs text-slate-400">{{ $f::tanggal($c->tanggal_mulai) }} – {{ $f::tanggal($c->tanggal_selesai) }}</span></p>
                @empty<p class="text-sm text-slate-400">Belum ada pengajuan.</p>@endforelse
            </div>
        </div>
    </div>
</div>
@endsection
