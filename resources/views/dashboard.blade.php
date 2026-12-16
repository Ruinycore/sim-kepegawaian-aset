@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
    <p class="mt-1 text-sm text-slate-500">
        {{ now()->translatedFormat('l, d F Y') }} · zona waktu {{ config('app.timezone') }}</p>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Total Pegawai', $totalPegawai, $pegawaiAktif.' aktif'],
            ['Total Aset', $totalAset, $asetDipakai.' sedang dipakai'],
            ['Peminjaman Aktif', $peminjamanAktif, $peminjamanTerlambat.' terlambat kembali'],
            ['Peran Anda', auth()->user()->role->label(), auth()->user()->email],
        ] as [$judul, $nilai, $keterangan])
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $judul }}</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $nilai }}</p>
                <p class="mt-1 truncate text-sm text-slate-500">{{ $keterangan }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">Pegawai per Departemen</h2>
            <canvas id="grafikDepartemen" height="220"></canvas>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">Aset per Kondisi</h2>
            <canvas id="grafikKondisi" height="220"></canvas>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">Mendekati Pensiun (≤ 2 tahun)</h2>
            @forelse ($mendekatiPensiun as $pegawai)
                <div class="flex items-center justify-between border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <span><span class="font-semibold">{{ $pegawai->nama }}</span>
                        <span class="text-slate-400">· {{ $pegawai->departemen }}</span></span>
                    <span class="text-slate-500">{{ $pegawai->sisaMasaKerja() }}</span>
                </div>
            @empty
                <p class="py-3 text-sm text-slate-400">Tidak ada pegawai yang mendekati pensiun.</p>
            @endforelse
        </div>

        @can('lihat-audit-log')
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <h2 class="font-bold text-slate-900">Aktivitas Terakhir (Audit Log)</h2>
                @forelse ($auditTerakhir as $log)
                    <div class="border-b border-slate-100 py-2.5 text-sm last:border-0">
                        <span class="font-semibold">{{ $log->user?->name ?? 'Sistem' }}</span>
                        {{ $log->aksi }} {{ $log->namaModel() }} #{{ $log->model_id }}
                        <span class="text-slate-400">· {{ $log->created_at->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="py-3 text-sm text-slate-400">Belum ada aktivitas tercatat.</p>
                @endforelse
            </div>
        @endcan
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
    new Chart(document.getElementById('grafikDepartemen'), {
        type: 'bar',
        data: {
            labels: @json($perDepartemen->pluck('departemen')),
            datasets: [{ label: 'Pegawai', data: @json($perDepartemen->pluck('total')),
                         backgroundColor: '#0f172a', borderRadius: 6 }],
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } },
    });
    new Chart(document.getElementById('grafikKondisi'), {
        type: 'doughnut',
        data: {
            labels: @json($perKondisi->pluck('kondisi')),
            datasets: [{ data: @json($perKondisi->pluck('total')),
                         backgroundColor: ['#059669', '#d97706', '#dc2626'] }],
        },
    });
    });
</script>
@endpush
