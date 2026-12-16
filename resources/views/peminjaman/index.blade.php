@extends('layouts.app')

@section('title', 'Peminjaman Aset')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">Peminjaman Aset</h1>
        @can('create', App\Models\PeminjamanAset::class)
            <a href="{{ route('peminjaman.create') }}"
               class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                + Catat Peminjaman</a>
        @endcan
    </div>

    <form method="GET" class="mt-5 flex gap-2">
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            <option value="dipinjam" @selected(request('status') === 'dipinjam')>Sedang dipinjam</option>
            <option value="dikembalikan" @selected(request('status') === 'dikembalikan')>Sudah dikembalikan</option>
        </select>
        <button class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="mt-5 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400">
                <tr>
                    <th class="px-5 py-3">Aset</th><th class="px-5 py-3">Peminjam</th>
                    <th class="px-5 py-3">Tanggal Pinjam</th><th class="px-5 py-3">Rencana Kembali</th>
                    <th class="px-5 py-3">Status</th><th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($peminjamans as $pinjam)
                    <tr class="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                        <td class="px-5 py-3">
                            <span class="font-semibold">{{ $pinjam->aset->nama }}</span>
                            <div class="text-xs text-slate-400">{{ $pinjam->aset->kode_aset }}</div>
                        </td>
                        <td class="px-5 py-3">{{ $pinjam->pegawai->nama }}</td>
                        <td class="px-5 py-3">{{ $pinjam->tanggal_pinjam->translatedFormat('d M Y') }}</td>
                        <td class="px-5 py-3">{{ $pinjam->tanggal_kembali_rencana?->translatedFormat('d M Y') ?? '-' }}</td>
                        <td class="px-5 py-3">
                            @if ($pinjam->status === 'dikembalikan')
                                <span class="rounded-full bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    Dikembalikan {{ $pinjam->tanggal_kembali?->translatedFormat('d M Y') }}</span>
                            @elseif ($pinjam->terlambat)
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Terlambat</span>
                            @else
                                <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-semibold text-sky-700">Dipinjam</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">
                            @if ($pinjam->status === 'dipinjam')
                                @can('update', $pinjam)
                                    <form method="POST" action="{{ route('peminjaman.kembalikan', $pinjam) }}"
                                          class="flex items-center justify-end gap-2">
                                        @csrf
                                        <select name="kondisi_saat_kembali" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                            <option value="baik">Baik</option>
                                            <option value="rusak_ringan">Rusak ringan</option>
                                            <option value="rusak_berat">Rusak berat</option>
                                        </select>
                                        <button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">
                                            Kembalikan</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Tidak ada peminjaman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $peminjamans->links() }}</div>
@endsection
