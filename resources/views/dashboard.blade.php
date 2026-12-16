@extends('layouts.app')
@section('judul', 'Dashboard')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#1e3a5f]">Dashboard</h1>
        <p class="text-sm text-slate-500">{{ $f::tanggal(now()) }} · zona waktu Asia/Jakarta · peran {{ auth()->user()->peran_aplikasi->value }}</p>
    </div>
    <form method="GET" class="tanpa-cetak flex flex-wrap items-end gap-2">
        <div><label class="label">Filter Unit Kerja</label>
            <select name="unit_kerja_id" class="input"><option value="">Seluruh Instansi</option>
                @foreach ($unitKerja as $u)<option value="{{ $u->id }}" @selected($unitTerpilih == $u->id)>{{ $u->nama_unit }}</option>@endforeach</select></div>
        <div><label class="label">Dari Tanggal</label><input type="date" name="dari" value="{{ request('dari') }}" class="input"></div>
        <div><label class="label">Sampai Tanggal</label><input type="date" name="sampai" value="{{ request('sampai') }}" class="input"></div>
        <button class="btn-utama">Terapkan</button>
    </form>
</div>

{{-- KPI --}}
<div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <div class="kartu border-l-4 border-l-[#1e3a5f] p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Pegawai Aktif</p>
        <p class="mt-1 text-3xl font-bold text-[#1e3a5f]">{{ $totalPegawaiAktif }}</p>
        <p class="text-xs {{ $perubahanPegawai >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
            {{ $perubahanPegawai >= 0 ? '▲' : '▼' }} {{ abs($perubahanPegawai) }}% dibanding bulan lalu</p>
    </div>
    <div class="kartu border-l-4 border-l-teal-600 p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Aset</p>
        <p class="mt-1 text-3xl font-bold text-[#1e3a5f]">{{ $totalAset }}</p>
        <p class="text-xs text-slate-500">Nilai buku {{ $f::rupiah($totalNilaiBuku) }}</p>
    </div>
    <a href="{{ route('persetujuan.index') }}" class="kartu border-l-4 border-l-amber-500 p-4 transition hover:shadow-md">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Pengajuan Menunggu Persetujuan</p>
        <p class="mt-1 text-3xl font-bold {{ $menunggu > 0 ? 'text-red-700' : 'text-[#1e3a5f]' }}">{{ $menunggu }}</p>
        <p class="text-xs text-teal-700">Buka Kotak Persetujuan →</p>
    </a>
    <div class="kartu border-l-4 border-l-red-600 p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Aset Kondisi Rusak</p>
        <p class="mt-1 text-3xl font-bold text-[#1e3a5f]">{{ $asetRusak }}</p>
        <p class="text-xs text-slate-500">{{ $totalAset > 0 ? round($asetRusak / $totalAset * 100, 1) : 0 }}% dari total aset</p>
    </div>
</div>

{{-- Perlu perhatian --}}
<div class="kartu mb-4 p-5">
    <h2 class="mb-3 font-bold text-[#1e3a5f]">Perlu Perhatian</h2>
    <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2 xl:grid-cols-3">
        <div>
            <p class="mb-1 font-semibold text-red-700">Dokumen kedaluwarsa ≤ 90 hari ({{ $peringatan['dokumen']->count() }})</p>
            @forelse ($peringatan['dokumen'] as $d)
                <a href="{{ route('pegawai.show', $d->pegawai_id) }}" class="block py-0.5 hover:text-teal-700">
                    {{ $d->jenis_dokumen }} — {{ $d->pegawai?->nama_lengkap }} ({{ $f::tanggal($d->tanggal_kedaluwarsa) }})</a>
            @empty<p class="text-slate-400">Tidak ada.</p>@endforelse
        </div>
        <div>
            <p class="mb-1 font-semibold text-amber-700">Pensiun ≤ 12 bulan ({{ $peringatan['pensiun']->count() }})</p>
            @forelse ($peringatan['pensiun'] as $p)
                <a href="{{ route('pegawai.show', $p) }}" class="block py-0.5 hover:text-teal-700">
                    {{ $p->nama_lengkap }} — {{ $f::tanggal($p->tanggal_pensiun) }}</a>
            @empty<p class="text-slate-400">Tidak ada.</p>@endforelse
        </div>
        <div>
            <p class="mb-1 font-semibold text-red-700">Peminjaman terlambat ({{ $peringatan['terlambat']->count() }})</p>
            @forelse ($peringatan['terlambat'] as $p)
                <a href="{{ route('peminjaman.index') }}" class="block py-0.5 hover:text-teal-700">
                    {{ $p->aset?->nama_aset }} — {{ $p->peminjam?->nama_lengkap }} (jatuh tempo {{ $f::tanggal($p->tanggal_rencana_kembali) }})</a>
            @empty<p class="text-slate-400">Tidak ada.</p>@endforelse
        </div>
        <div>
            <p class="mb-1 font-semibold text-amber-700">Pemeliharaan preventif terlewat ({{ $peringatan['pemeliharaan']->count() }})</p>
            @forelse ($peringatan['pemeliharaan'] as $p)
                <a href="{{ route('pemeliharaan.index') }}" class="block py-0.5 hover:text-teal-700">
                    {{ $p->aset?->nama_aset }} — terjadwal {{ $f::tanggal($p->tanggal_mulai) }}</a>
            @empty<p class="text-slate-400">Tidak ada.</p>@endforelse
        </div>
        <div>
            <p class="mb-1 font-semibold text-red-700">Jabatan melebihi kuota formasi ({{ $peringatan['kuota']->count() }})</p>
            @forelse ($peringatan['kuota'] as $j)
                <a href="{{ route('jabatan.index') }}" class="block py-0.5 hover:text-teal-700">
                    {{ $j->nama_jabatan }} — terisi {{ $j->terisi }} dari kuota {{ $j->kuota_formasi }}</a>
            @empty<p class="text-slate-400">Tidak ada.</p>@endforelse
        </div>
    </div>
</div>

@php
    $grafik = [
        ['trenPegawai', 'Tren Pegawai Aktif 12 Bulan (+ rata-rata bergerak 3 bulan)', $kesimpulan['tren']],
        ['golongan', 'Komposisi Pegawai per Golongan', $kesimpulan['golongan']],
        ['piramida', 'Piramida Usia Pegawai (rentang 5 tahunan)', $kesimpulan['golongan']],
        ['pendidikan', 'Sebaran Pendidikan Terakhir', $kesimpulan['pendidikan']],
        ['perUnit', 'Pegawai per Unit Kerja (10 teratas)', $kesimpulan['tren']],
        ['kondisi', 'Komposisi Kondisi Aset', $kesimpulan['kondisi']],
        ['kelompok', 'Nilai Perolehan per Kelompok BMN', $kesimpulan['nilaiBuku']],
        ['trenBuku', 'Tren Nilai Buku Aset 5 Tahun', $kesimpulan['nilaiBuku']],
        ['unitNilai', 'Unit Kerja dengan Nilai Aset Tertinggi', $kesimpulan['nilaiBuku']],
        ['biaya', 'Biaya Pemeliharaan per Bulan', $kesimpulan['biaya']],
    ];
@endphp
<div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
    @foreach ($grafik as [$id, $judul, $simpulan])
        <div class="kartu p-5">
            <h3 class="mb-3 font-bold text-[#1e3a5f]">{{ $judul }}</h3>
            <div class="relative h-64"><canvas id="grafik-{{ $id }}"></canvas></div>
            <p class="mt-3 border-t border-slate-100 pt-2 text-[13px] italic text-slate-600">{{ $simpulan }}</p>
        </div>
    @endforeach
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const navy = '#1e3a5f', teal = '#0f766e', terang = '#14b8a6', amber = '#d97706', merah = '#dc2626';
    const buat = (id, cfg) => { const el = document.getElementById('grafik-' + id); if (el) new Chart(el, cfg); };
    buat('trenPegawai', { type: 'line', data: { labels: @json($trenLabel), datasets: [
        { label: 'Pegawai Aktif', data: @json($trenPegawai), borderColor: navy, backgroundColor: navy, tension: .3 },
        { label: 'Rata-rata Bergerak 3 Bulan', data: @json($trenRata), borderColor: terang, borderDash: [6,4], tension: .3 } ] },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } } });
    buat('golongan', { type: 'bar', data: { labels: @json($golonganLabel), datasets: [
        @foreach ($golonganSeri as $status => $data)
        { label: '{{ $status }}', data: @json($data), backgroundColor: '{{ ['PNS' => '#1e3a5f','PPPK' => '#0f766e','Honorer' => '#d97706','Kontrak' => '#94a3b8'][$status] }}' },
        @endforeach ] },
        options: { maintainAspectRatio: false, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } } } } });
    buat('piramida', { type: 'bar', data: { labels: @json($piramidaLabel), datasets: [
        { label: 'Laki-laki', data: @json($piramidaL), backgroundColor: navy },
        { label: 'Perempuan', data: @json($piramidaP), backgroundColor: terang } ] },
        options: { indexAxis: 'y', maintainAspectRatio: false, scales: { x: { stacked: true, ticks: { callback: v => Math.abs(v) } }, y: { stacked: true } } } });
    buat('pendidikan', { type: 'doughnut', data: { labels: @json($pendidikan->pluck('pendidikan_terakhir')),
        datasets: [{ data: @json($pendidikan->pluck('total')), backgroundColor: [navy, teal, terang, amber, '#64748b', '#38bdf8', merah] }] },
        options: { maintainAspectRatio: false } });
    buat('perUnit', { type: 'bar', data: { labels: @json($perUnit->pluck('nama_unit')),
        datasets: [{ label: 'Pegawai', data: @json($perUnit->pluck('total')), backgroundColor: navy }] },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } } } });
    buat('kondisi', { type: 'doughnut', data: { labels: ['Baik','Rusak Ringan','Rusak Berat'],
        datasets: [{ data: [{{ $kondisi['Baik'] ?? 0 }}, {{ $kondisi['Rusak Ringan'] ?? 0 }}, {{ $kondisi['Rusak Berat'] ?? 0 }}],
            backgroundColor: [teal, amber, merah] }] }, options: { maintainAspectRatio: false } });
    buat('kelompok', { type: 'bar', data: { labels: @json($perKelompok->pluck('kelompok_bmn')),
        datasets: [{ label: 'Nilai Perolehan (Rp)', data: @json($perKelompok->pluck('total')->map(fn ($v) => (float) $v)), backgroundColor: teal }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } } } });
    buat('trenBuku', { type: 'line', data: { labels: @json($trenBukuLabel),
        datasets: [{ label: 'Nilai Buku (Rp)', data: @json($trenBuku), borderColor: teal, backgroundColor: 'rgba(20,184,166,.25)', fill: true, tension: .3 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } } } });
    buat('unitNilai', { type: 'bar', data: { labels: @json($unitNilaiAset->pluck('nama_unit')),
        datasets: [{ label: 'Nilai Buku (Rp)', data: @json($unitNilaiAset->pluck('total')->map(fn ($v) => (float) $v)), backgroundColor: navy }] },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } } } });
    buat('biaya', { type: 'bar', data: { labels: @json($biayaLabel),
        datasets: [{ label: 'Biaya Pemeliharaan (Rp)', data: @json($biayaBulan), backgroundColor: amber }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } } } });
});
</script>
@endpush
@endsection
