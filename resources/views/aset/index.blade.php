@extends('layouts.app')

@section('title', 'Data Aset')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">Data Aset</h1>
        <div class="flex flex-wrap gap-2">
            @can('ekspor-data')
                <a href="{{ route('aset.export-excel') }}"
                   class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Ekspor Excel</a>
                <a href="{{ route('aset.laporan-pdf') }}"
                   class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">Laporan PDF</a>
            @endcan
            @can('create', App\Models\Aset::class)
                <a href="{{ route('aset.create') }}"
                   class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">+ Tambah Aset</a>
            @endcan
        </div>
    </div>

    <form method="GET" class="mt-5 flex flex-wrap gap-2">
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari kode, nama, merek..."
               class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <select name="kategori" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua kategori</option>
            @foreach ($kategoris as $kategori)
                <option value="{{ $kategori }}" @selected(request('kategori') === $kategori)>{{ $kategori }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach (['tersedia', 'dipakai', 'maintenance', 'dihapus'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="mt-5 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400">
                <tr>
                    <th class="px-5 py-3">Aset</th><th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Nilai Buku</th><th class="px-5 py-3">Kondisi</th>
                    <th class="px-5 py-3">Status</th><th class="px-5 py-3">Penanggung Jawab</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($asets as $aset)
                    <tr class="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                        <td class="px-5 py-3">
                            <a href="{{ route('aset.show', $aset) }}" class="font-semibold text-slate-900 hover:underline">
                                {{ $aset->nama }}</a>
                            <div class="text-xs text-slate-400">{{ $aset->kode_aset }} · {{ $aset->merek }}</div>
                        </td>
                        <td class="px-5 py-3">{{ $aset->kategori }}</td>
                        <td class="px-5 py-3">Rp {{ number_format((float) $aset->nilaiBuku(), 0, ',', '.') }}</td>
                        <td class="px-5 py-3">{{ str_replace('_', ' ', $aset->kondisi) }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ $aset->status === 'tersedia' ? 'bg-emerald-100 text-emerald-700'
                                   : ($aset->status === 'dipakai' ? 'bg-sky-100 text-sky-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ ucfirst($aset->status) }}</span>
                        </td>
                        <td class="px-5 py-3">{{ $aset->penanggungJawab?->nama ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Tidak ada data aset.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $asets->links() }}</div>
@endsection
