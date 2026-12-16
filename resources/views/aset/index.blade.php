@extends('layouts.app')
@section('judul', 'Daftar Aset')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-bold text-[#1e3a5f]">Daftar Aset (Barang Milik Negara)</h1>
    <div class="flex flex-wrap gap-2 tanpa-cetak">
        <a href="{{ route('aset.index', array_merge(request()->query(), ['mode' => 'tabel'])) }}"
           class="{{ $mode === 'tabel' ? 'btn-utama' : 'btn-netral' }}">Mode Tabel</a>
        <a href="{{ route('aset.index', array_merge(request()->query(), ['mode' => 'kartu'])) }}"
           class="{{ $mode === 'kartu' ? 'btn-utama' : 'btn-netral' }}">Mode Kartu</a>
        @can('create', App\Models\Aset::class)<a href="{{ route('aset.create') }}" class="btn-utama">+ Tambah Aset</a>@endcan
        @can('ekspor-data')
            <a href="{{ route('aset.export-excel', request()->query()) }}" class="btn-aksen">Ekspor Excel (sesuai filter)</a>
            <a href="{{ route('aset.laporan-pdf', request()->query()) }}" class="btn-netral">Laporan PDF</a>
        @endcan
    </div>
</div>

<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach ([
        ['Total Unit Aset', number_format($ringkasan->total_unit, 0, ',', '.')],
        ['Total Nilai Perolehan', $f::rupiah($ringkasan->total_perolehan)],
        ['Total Nilai Buku', $f::rupiah($ringkasan->total_buku)],
        ['Aset Rusak', number_format($ringkasan->total_rusak, 0, ',', '.').' unit'],
    ] as [$label, $nilai])
        <div class="kartu border-l-4 border-l-teal-600 p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
            <p class="mt-1 text-lg font-bold text-[#1e3a5f]">{{ $nilai }}</p>
        </div>
    @endforeach
</div>

<form method="GET" class="kartu tanpa-cetak mb-4 grid grid-cols-2 gap-3 p-4 md:grid-cols-4 xl:grid-cols-6">
    <input type="hidden" name="mode" value="{{ $mode }}">
    <div class="col-span-2"><label class="label">Pencarian</label>
        <input name="cari" value="{{ request('cari') }}" class="input" placeholder="Kode, nama, merk…"></div>
    <div><label class="label">Kategori</label>
        <select name="kategori_id" class="input"><option value="">Semua</option>
            @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori_id') == $k->id)>{{ $k->nama_kategori }}</option>@endforeach</select></div>
    <div><label class="label">Kelompok BMN</label>
        <select name="kelompok_bmn" class="input"><option value="">Semua</option>
            @foreach (['Tanah','Peralatan dan Mesin','Gedung dan Bangunan','Jalan Irigasi dan Jaringan','Aset Tetap Lainnya','Aset Tak Berwujud'] as $o)
                <option @selected(request('kelompok_bmn') === $o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Unit Kerja</label>
        <select name="unit_kerja_id" class="input"><option value="">Semua</option>
            @foreach ($unitKerja as $u)<option value="{{ $u->id }}" @selected(request('unit_kerja_id') == $u->id)>{{ $u->nama_unit }}</option>@endforeach</select></div>
    <div><label class="label">Kondisi</label>
        <select name="kondisi" class="input"><option value="">Semua</option>
            @foreach (['Baik','Rusak Ringan','Rusak Berat'] as $o)<option @selected(request('kondisi') === $o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Status</label>
        <select name="status_aset" class="input"><option value="">Semua</option>
            @foreach (['Tersedia','Digunakan','Dipinjam','Dalam Perbaikan','Dihapuskan'] as $o)<option @selected(request('status_aset') === $o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Sumber Dana</label>
        <select name="sumber_dana" class="input"><option value="">Semua</option>
            @foreach (['APBN','APBD','Hibah','Swadaya','Lainnya'] as $o)<option @selected(request('sumber_dana') === $o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Tahun Perolehan dari</label><input type="number" name="tahun_dari" value="{{ request('tahun_dari') }}" class="input"></div>
    <div><label class="label">sampai</label><input type="number" name="tahun_sampai" value="{{ request('tahun_sampai') }}" class="input"></div>
    <div><label class="label">Nilai Perolehan minimum</label><input type="number" name="nilai_min" value="{{ request('nilai_min') }}" class="input"></div>
    <div><label class="label">maksimum</label><input type="number" name="nilai_maks" value="{{ request('nilai_maks') }}" class="input"></div>
    <div class="col-span-2 flex items-end gap-2">
        <button class="btn-utama">Terapkan Filter</button>
        <a href="{{ route('aset.index') }}" class="btn-netral">Atur Ulang</a>
    </div>
</form>

@if ($mode === 'kartu')
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($aset as $a)
            <a href="{{ route('aset.show', $a) }}" class="kartu overflow-hidden transition hover:shadow-md">
                @if ($a->foto_aset)<img src="{{ asset('storage/'.$a->foto_aset) }}" class="h-36 w-full object-cover" alt="">
                @else<div class="flex h-36 items-center justify-center bg-[#1e3a5f] text-4xl font-bold text-teal-300">{{ mb_substr($a->nama_aset, 0, 1) }}</div>@endif
                <div class="p-4">
                    <p class="font-semibold text-[#1e3a5f]">{{ $a->nama_aset }}</p>
                    <p class="font-mono text-xs text-slate-500">{{ $a->kode_aset }} · {{ $a->kategori?->nama_kategori }}</p>
                    <p class="mt-2 text-sm">Nilai buku <strong>{{ $f::rupiah($a->hitungNilaiBuku()) }}</strong></p>
                    <div class="mt-2 flex gap-1.5">@include('partials.badge', ['status' => $a->kondisi]) @include('partials.badge', ['status' => $a->status_aset])</div>
                </div>
            </a>
        @empty
            <div class="kartu sm:col-span-2 lg:col-span-3 xl:col-span-4">@include('partials.kosong', ['judul' => 'Tidak ada aset yang sesuai filter'])</div>
        @endforelse
    </div>
@else
    <div class="kartu overflow-x-auto">
        <table class="tabel-padat w-full">
            <thead><tr><th>Kode Aset</th><th>Nama</th><th>Kategori</th><th>Unit Kerja</th><th>Lokasi</th>
                <th>Kondisi</th><th>Status</th><th class="text-right">Nilai Perolehan</th><th class="text-right">Nilai Buku</th><th class="tanpa-cetak">Aksi</th></tr></thead>
            <tbody>
            @forelse ($aset as $a)
                <tr class="cursor-pointer" onclick="window.location='{{ route('aset.show', $a) }}'">
                    <td class="font-mono text-xs">{{ $a->kode_aset }}</td>
                    <td class="font-medium text-slate-800">{{ $a->nama_aset }}<span class="block text-xs font-normal text-slate-400">{{ $a->merk }}</span></td>
                    <td>{{ $a->kategori?->nama_kategori }}</td>
                    <td>{{ $a->unitKerja?->nama_unit }}</td>
                    <td>{{ $a->lokasi_detail ?? '-' }}</td>
                    <td>@include('partials.badge', ['status' => $a->kondisi])</td>
                    <td>@include('partials.badge', ['status' => $a->status_aset])</td>
                    <td class="text-right">{{ $f::rupiah($a->nilai_perolehan) }}</td>
                    <td class="text-right font-medium">{{ $f::rupiah($a->hitungNilaiBuku()) }}</td>
                    <td class="tanpa-cetak whitespace-nowrap" onclick="event.stopPropagation()">
                        <a href="{{ route('aset.show', $a) }}" class="font-medium text-teal-700 hover:underline">Detail</a>
                        @can('update', $a)<a href="{{ route('aset.edit', $a) }}" class="ml-2 font-medium text-[#1e3a5f] hover:underline">Ubah</a>@endcan
                        @can('delete', $a)<span class="ml-2">@include('partials.konfirmasi-hapus', ['aksi' => route('aset.destroy', $a), 'nama' => $a->nama_aset])</span>@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="10">@include('partials.kosong', ['judul' => 'Tidak ada aset yang sesuai filter'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif
<div class="mt-4">{{ $aset->links() }}</div>
@endsection
