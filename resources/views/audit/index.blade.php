@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
    <h1 class="text-2xl font-bold text-slate-900">Audit Log</h1>
    <p class="mt-1 text-sm text-slate-500">
        Semua perubahan data tercatat otomatis oleh Model Observer — siapa, kapan, dan apa yang berubah.</p>

    <form method="GET" class="mt-5 flex flex-wrap gap-2">
        <select name="aksi" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua aksi</option>
            @foreach (['dibuat', 'diubah', 'dihapus'] as $aksi)
                <option value="{{ $aksi }}" @selected(request('aksi') === $aksi)>{{ ucfirst($aksi) }}</option>
            @endforeach
        </select>
        <select name="model" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua data</option>
            @foreach (['Pegawai', 'Aset', 'PeminjamanAset', 'User'] as $model)
                <option value="{{ $model }}" @selected(request('model') === $model)>{{ $model }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-slate-700 px-4 py-2 text-sm font-semibold text-white">Filter</button>
    </form>

    <div class="mt-5 overflow-x-auto rounded-2xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-400">
                <tr>
                    <th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Pengguna</th>
                    <th class="px-5 py-3">Aksi</th><th class="px-5 py-3">Data</th>
                    <th class="px-5 py-3">Perubahan</th><th class="px-5 py-3">IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr class="border-b border-slate-100 align-top last:border-0">
                        <td class="whitespace-nowrap px-5 py-3">
                            {{ $log->created_at->translatedFormat('d M Y H:i:s') }}</td>
                        <td class="px-5 py-3">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ $log->aksi === 'dibuat' ? 'bg-emerald-100 text-emerald-700'
                                   : ($log->aksi === 'diubah' ? 'bg-sky-100 text-sky-700' : 'bg-red-100 text-red-700') }}">
                                {{ ucfirst($log->aksi) }}</span>
                        </td>
                        <td class="px-5 py-3">{{ $log->namaModel() }} #{{ $log->model_id }}</td>
                        <td class="max-w-md px-5 py-3 text-xs text-slate-500">
                            @if ($log->aksi === 'diubah' && $log->data_baru)
                                @foreach ($log->data_baru as $kolom => $baru)
                                    <div><span class="font-semibold">{{ $kolom }}</span>:
                                        {{ $log->data_lama[$kolom] ?? '-' }} → {{ is_scalar($baru) ? $baru : json_encode($baru) }}</div>
                                @endforeach
                            @elseif ($log->data_baru)
                                {{ collect($log->data_baru)->only(['nama', 'kode_aset', 'nip', 'email'])->implode(' · ') }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-5 py-3 text-slate-400">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada audit log.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
