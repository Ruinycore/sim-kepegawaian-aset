@extends('layouts.app')
@section('judul', 'Data Terhapus')
@section('konten')
<h1 class="mb-1 text-xl font-bold text-[#1e3a5f]">Data Terhapus</h1>
<p class="mb-4 text-sm text-slate-600">Penghapusan bersifat lunak — tidak ada data yang dihapus permanen. Superadmin dapat memulihkan data di bawah ini.</p>
@foreach ($daftar as $kelompok)
    <div class="kartu mb-4 overflow-x-auto">
        <h2 class="border-b border-slate-100 px-4 py-3 font-bold text-[#1e3a5f]">{{ $kelompok['label'] }} ({{ $kelompok['data']->count() }})</h2>
        <table class="tabel-padat w-full">
            <thead><tr><th>Nama/Ringkasan</th><th>Dihapus Pada</th><th class="tanpa-cetak">Aksi</th></tr></thead>
            <tbody>
            @forelse ($kelompok['data'] as $d)
                <tr><td>{{ $d->{$kelompok['kolom']} ?? ('#'.$d->id) }}</td>
                    <td>{{ \App\Support\Format::tanggalWaktu($d->deleted_at) }}</td>
                    <td class="tanpa-cetak">
                        <form method="POST" action="{{ route('data-terhapus.pulihkan', [$kelompok['kunci'], $d->id]) }}" class="inline">
                            @csrf<button class="font-medium text-teal-700 hover:underline">Pulihkan</button></form>
                    </td></tr>
            @empty<tr><td colspan="3" class="px-4 py-3 text-sm text-slate-400">Tidak ada data terhapus pada kelompok ini.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
@endforeach
@endsection
