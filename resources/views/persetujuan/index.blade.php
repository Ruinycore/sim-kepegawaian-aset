@extends('layouts.app')
@section('judul', 'Kotak Persetujuan')
@section('konten')
<h1 class="mb-1 text-xl font-bold text-[#1e3a5f]">Kotak Persetujuan</h1>
<p class="mb-4 text-sm text-slate-600">Semua pengajuan yang menunggu tindakan Anda, diurutkan dari yang paling lama menunggu.</p>
<div class="kartu overflow-x-auto">
    <table class="tabel-padat w-full">
        <thead><tr><th>Jenis</th><th>Pengajuan</th><th>Status Saat Ini</th><th>Menunggu Sejak</th><th class="tanpa-cetak">Tindakan</th></tr></thead>
        <tbody>
        @forelse ($daftar as $item)
            <tr>
                <td><span class="badge bg-sky-100 text-sky-800">{{ $item['jenis'] }}</span></td>
                <td class="font-medium">{{ $item['judul'] }}</td>
                <td>@include('partials.badge', ['status' => $item['model']->status_pengajuan ?? $item['model']->status_peminjaman])</td>
                <td>{{ \App\Support\Format::tanggalWaktu($item['sejak']) }}<span class="block text-xs text-slate-400">{{ $item['sejak']->diffForHumans() }}</span></td>
                <td class="tanpa-cetak whitespace-nowrap">
                    <form method="POST" action="{{ $item['setujui'] }}" class="inline">@csrf
                        <button class="btn-aksen px-3 py-1 text-xs">Setujui</button></form>
                    <form method="POST" action="{{ $item['tolak'] }}" class="ml-1 inline"
                          onsubmit="const a=prompt('Alasan penolakan (wajib):'); if(!a) return false; this.{{ $item['field_tolak'] }}.value=a;">
                        @csrf<input type="hidden" name="{{ $item['field_tolak'] }}">
                        <button class="btn-bahaya px-3 py-1 text-xs">Tolak</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">@include('partials.kosong', ['judul' => 'Tidak ada pengajuan yang menunggu', 'pesan' => 'Semua pengajuan sudah Anda tindaklanjuti.'])</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
