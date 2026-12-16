@extends('layouts.app')
@section('judul', $judul)
@section('konten')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-bold text-[#1e3a5f]">{{ $judul }}</h1>
    <div class="flex gap-2 tanpa-cetak">
        @foreach (['excel' => 'Excel', 'csv' => 'CSV', 'pdf' => 'PDF Berkop'] as $format => $label)
            <a class="btn-aksen" href="{{ route('laporan.ekspor', ['siap_pakai' => $kunci, 'format' => $format]) }}">{{ $label }}</a>
        @endforeach
        <button onclick="window.print()" class="btn-netral">Cetak</button>
        <a href="{{ route('laporan.index') }}" class="btn-netral">Kembali</a>
    </div>
</div>
<div class="kartu overflow-x-auto">
    <table class="tabel-padat w-full">
        <thead><tr>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($baris as $r)
            <tr>@foreach ($r as $sel)<td>{{ is_numeric($sel) && $sel >= 100000 ? \App\Support\Format::rupiah($sel) : $sel }}</td>@endforeach</tr>
        @empty<tr><td colspan="{{ count($kolom) }}">@include('partials.kosong')</td></tr>@endforelse
        </tbody>
    </table>
</div>
@endsection
