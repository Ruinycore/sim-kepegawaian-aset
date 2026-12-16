@extends('layouts.app')

@section('title', 'Data Pegawai')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">Data Pegawai</h1>
        <div class="flex gap-2">
            @can('ekspor-data')
                <a href="{{ route('pegawai.export-excel') }}"
                   class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
                    Ekspor Excel</a>
            @endcan
            @can('create', App\Models\Pegawai::class)
                <a href="{{ route('pegawai.create') }}"
                   class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    + Tambah Pegawai</a>
            @endcan
        </div>
    </div>

    <form method="GET" class="mt-5 flex flex-wrap gap-2">
        <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama, NIP, jabatan..."
               class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <select name="departemen" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua departemen</option>
            @foreach ($departemens as $departemen)
                <option value="{{ $departemen }}" @selected(request('departemen') === $departemen)>{{ $departemen }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach (['aktif', 'cuti', 'nonaktif'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="mt-5 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400">
                <tr>
                    <th class="px-5 py-3">Pegawai</th><th class="px-5 py-3">Jabatan</th>
                    <th class="px-5 py-3">Departemen</th><th class="px-5 py-3">Masa Kerja</th>
                    <th class="px-5 py-3">Status</th><th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pegawais as $pegawai)
                    <tr class="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                        <td class="px-5 py-3">
                            <a href="{{ route('pegawai.show', $pegawai) }}" class="font-semibold text-slate-900 hover:underline">
                                {{ $pegawai->nama }}</a>
                            <div class="text-xs text-slate-400">NIP {{ $pegawai->nip }}</div>
                        </td>
                        <td class="px-5 py-3">{{ $pegawai->jabatan }}</td>
                        <td class="px-5 py-3">{{ $pegawai->departemen }}</td>
                        <td class="px-5 py-3">{{ $pegawai->masaKerja() }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ $pegawai->status === 'aktif' ? 'bg-emerald-100 text-emerald-700'
                                   : ($pegawai->status === 'cuti' ? 'bg-amber-100 text-amber-700' : 'bg-slate-200 text-slate-600') }}">
                                {{ ucfirst($pegawai->status) }}</span>
                        </td>
                        <td class="px-5 py-3 text-right">
                            @can('update', $pegawai)
                                <a href="{{ route('pegawai.edit', $pegawai) }}" class="font-semibold text-slate-600 hover:underline">Ubah</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Tidak ada data pegawai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $pegawais->links() }}</div>
@endsection
