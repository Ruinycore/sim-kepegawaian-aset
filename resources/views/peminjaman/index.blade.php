@extends('layouts.app')
@section('judul', 'Peminjaman Aset')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-bold text-[#1e3a5f]">Peminjaman Aset</h1>
    <a href="{{ route('peminjaman.create') }}" class="btn-utama tanpa-cetak">+ Ajukan Peminjaman</a>
</div>
<form method="GET" class="kartu tanpa-cetak mb-4 flex flex-wrap items-end gap-3 p-4">
    <div><label class="label">Filter Status</label>
        <select name="status" class="input"><option value="">Semua</option>
            @foreach (['Diajukan','Disetujui','Ditolak','Dipinjam','Dikembalikan','Terlambat','Hilang'] as $o)
                <option @selected(request('status') === $o)>{{ $o }}</option>@endforeach</select></div>
    <button class="btn-utama">Terapkan</button>
    <a href="{{ route('peminjaman.index') }}" class="btn-netral">Atur Ulang</a>
</form>
<div class="kartu overflow-x-auto">
    <table class="tabel-padat w-full">
        <thead><tr><th>Aset</th><th>Peminjam</th><th>Tanggal Pinjam</th><th>Rencana Kembali</th><th>Keperluan</th><th>Status</th><th class="tanpa-cetak">Aksi</th></tr></thead>
        <tbody>
        @forelse ($peminjaman as $p)
            <tr class="{{ $p->terlambat ? 'bg-red-50' : '' }}">
                <td class="font-medium">{{ $p->aset?->nama_aset }}<span class="block font-mono text-xs font-normal text-slate-400">{{ $p->aset?->kode_aset }}</span></td>
                <td>{{ $p->peminjam?->nama_lengkap }}</td>
                <td>{{ $f::tanggal($p->tanggal_pinjam) }}</td>
                <td class="{{ $p->terlambat ? 'font-bold text-red-700' : '' }}">{{ $f::tanggal($p->tanggal_rencana_kembali) }}</td>
                <td>{{ $p->keperluan }}</td>
                <td>@include('partials.badge', ['status' => $p->status_peminjaman])</td>
                <td class="tanpa-cetak whitespace-nowrap">
                    @if ($p->status_peminjaman === 'Diajukan')
                        @can('setujui-aset')
                            <form method="POST" action="{{ route('peminjaman.setujui', $p) }}" class="inline">@csrf
                                <button class="font-medium text-teal-700 hover:underline">Setujui</button></form>
                            <form method="POST" action="{{ route('peminjaman.tolak', $p) }}" class="ml-2 inline"
                                  onsubmit="const a=prompt('Alasan penolakan peminjaman {{ addslashes($p->aset?->nama_aset ?? '') }}:'); if(!a) return false; this.catatan.value=a;">
                                @csrf<input type="hidden" name="catatan"><button class="font-medium text-red-700 hover:underline">Tolak</button></form>
                        @endcan
                    @endif
                    @if (in_array($p->status_peminjaman, ['Dipinjam','Terlambat'], true))
                        <form method="POST" action="{{ route('peminjaman.kembalikan', $p) }}" class="flex items-center gap-1">
                            @csrf
                            <select name="kondisi_saat_kembali" required class="input w-36 py-1 text-xs">
                                <option value="">Kondisi kembali…</option>
                                @foreach (['Baik','Rusak Ringan','Rusak Berat','Hilang'] as $o)<option>{{ $o }}</option>@endforeach
                            </select>
                            <button class="font-medium text-[#1e3a5f] hover:underline">Kembalikan</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7">@include('partials.kosong', ['judul' => 'Belum ada peminjaman'])</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $peminjaman->links() }}</div>
@endsection
