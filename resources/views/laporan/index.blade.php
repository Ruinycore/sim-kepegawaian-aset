@extends('layouts.app')
@section('judul', 'Laporan & Analitik')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Laporan &amp; Analitik</h1>

<div class="kartu mb-4 p-5">
    <h2 class="mb-3 font-bold text-[#1e3a5f]">Laporan Siap Pakai</h2>
    <div class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($siapPakai as $kunci => $label)
            <div class="flex items-center justify-between gap-2 rounded-md border border-slate-200 px-3 py-2.5">
                <a href="{{ route('laporan.siap-pakai', $kunci) }}" class="text-sm font-medium text-[#1e3a5f] hover:text-teal-700">{{ $label }}</a>
                <span class="flex shrink-0 gap-1 text-xs">
                    <a class="rounded bg-teal-700 px-2 py-1 font-medium text-white" href="{{ route('laporan.ekspor', ['siap_pakai' => $kunci, 'format' => 'excel']) }}">Excel</a>
                    <a class="rounded bg-slate-600 px-2 py-1 font-medium text-white" href="{{ route('laporan.ekspor', ['siap_pakai' => $kunci, 'format' => 'csv']) }}">CSV</a>
                    <a class="rounded bg-red-700 px-2 py-1 font-medium text-white" href="{{ route('laporan.ekspor', ['siap_pakai' => $kunci, 'format' => 'pdf']) }}">PDF</a>
                </span>
            </div>
        @endforeach
    </div>
</div>

<form method="GET" class="kartu tanpa-cetak mb-4 grid grid-cols-1 gap-4 p-5 md:grid-cols-3">
    <h2 class="font-bold text-[#1e3a5f] md:col-span-3">Pembuat Laporan</h2>
    <div><label class="label">Sumber Data</label>
        <select name="sumber" class="input" onchange="this.form.submit()">
            @foreach ($sumber as $k => $label)<option value="{{ $k }}" @selected($kunci === $k)>{{ $label }}</option>@endforeach
        </select></div>
    <div><label class="label">Pengelompokan</label>
        <select name="grup" class="input">
            @foreach ($def['grup'] as $k => $label)<option value="{{ $k }}" @selected($grup === $k)>{{ $label }}</option>@endforeach
        </select></div>
    <div><label class="label">Agregasi</label>
        <select name="agregasi" class="input">
            @foreach (['jumlah' => 'Jumlah (count)', 'total' => 'Total (sum)', 'rata_rata' => 'Rata-rata', 'minimum' => 'Minimum', 'maksimum' => 'Maksimum'] as $k => $label)
                <option value="{{ $k }}" @selected($agregasi === $k)>{{ $label }}</option>@endforeach
        </select></div>
    <div><label class="label">Kolom Numerik (untuk agregasi selain jumlah)</label>
        <select name="kolom_numerik" class="input">
            @forelse ($def['numerik'] as $k)<option value="{{ $k }}" @selected($kolomNumerik === $k)>{{ $def['kolom'][$k] }}</option>
            @empty<option value="">— tidak ada —</option>@endforelse
        </select></div>
    <div><label class="label">Filter Unit Kerja</label>
        <select name="unit_kerja_id" class="input"><option value="">Seluruh Instansi</option>
            @foreach ($unitKerja as $u)<option value="{{ $u->id }}" @selected(request('unit_kerja_id') == $u->id)>{{ $u->nama_unit }}</option>@endforeach
        </select></div>
    <div>
        <span class="label">Kolom yang Ditampilkan</span>
        <div class="flex flex-wrap gap-x-4 gap-y-1.5 text-sm">
            @foreach ($def['kolom'] as $k => $label)
                <label class="flex items-center gap-1.5"><input type="checkbox" name="kolom[]" value="{{ $k }}"
                    @checked(in_array($k, $kolomDipilih, true)) class="rounded border-slate-300">{{ $label }}</label>
            @endforeach
        </div>
    </div>
    <div class="flex flex-wrap items-end gap-2 md:col-span-3">
        <button class="btn-utama">Terapkan</button>
        @foreach (['excel' => 'Ekspor Excel', 'csv' => 'Ekspor CSV', 'pdf' => 'Ekspor PDF Berkop'] as $format => $label)
            <a class="btn-aksen" href="{{ route('laporan.ekspor', array_merge(request()->query(), ['format' => $format])) }}">{{ $label }}</a>
        @endforeach
    </div>
</form>

<div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
    <div class="kartu p-5">
        <h3 class="mb-3 font-bold text-[#1e3a5f]">Tabel Pivot — {{ $def['grup'][$grup] }}</h3>
        <table class="tabel-padat w-full">
            <thead><tr><th>Kelompok</th><th class="text-right">{{ ucfirst(str_replace('_', ' ', $agregasi)) }}</th></tr></thead>
            <tbody>
            @forelse ($pivot as $kelompok => $nilai)
                <tr><td>{{ $kelompok }}</td><td class="text-right font-medium">{{ is_numeric($nilai) && $nilai >= 1000 ? number_format($nilai, 0, ',', '.') : $nilai }}</td></tr>
            @empty<tr><td colspan="2">@include('partials.kosong')</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <div class="kartu p-5">
        <h3 class="mb-3 font-bold text-[#1e3a5f]">Grafik Hasil Pengelompokan</h3>
        <div class="relative h-72"><canvas id="grafik-pivot"></canvas></div>
    </div>
</div>

<div class="kartu mt-4 overflow-x-auto">
    <table class="tabel-padat w-full">
        <thead><tr>@foreach ($kolomDipilih as $k)<th>{{ $def['kolom'][$k] }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($baris->take(100) as $r)
            <tr>@foreach ($r as $sel)<td>{{ is_numeric($sel) && $sel >= 100000 ? \App\Support\Format::rupiah($sel) : $sel }}</td>@endforeach</tr>
        @empty<tr><td colspan="{{ count($kolomDipilih) }}">@include('partials.kosong')</td></tr>@endforelse
        </tbody>
    </table>
    @if ($baris->count() > 100)<p class="px-4 py-2 text-xs text-slate-500">Menampilkan 100 baris pertama dari {{ $baris->count() }}. Ekspor untuk data lengkap.</p>@endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('grafik-pivot');
    if (el) new Chart(el, { type: 'bar', data: { labels: @json($pivot->keys()),
        datasets: [{ label: '{{ ucfirst(str_replace('_', ' ', $agregasi)) }}', data: @json($pivot->values()), backgroundColor: '#0f766e' }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } } } });
});
</script>
@endpush
@endsection
