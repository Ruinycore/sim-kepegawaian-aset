@extends('layouts.app')
@section('judul', 'Kategori Aset')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Kategori Aset</h1>
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="kartu overflow-x-auto lg:col-span-2">
        <table class="tabel-padat w-full">
            <thead><tr><th>Kode</th><th>Nama Kategori</th><th>Kelompok BMN</th><th>Umur Ekonomis</th><th>Metode</th><th>Jumlah Aset</th><th class="tanpa-cetak">Aksi</th></tr></thead>
            <tbody>
            @forelse ($kategori as $k)
                <tr><td class="font-mono text-xs">{{ $k->kode_kategori }}</td>
                    <td class="font-medium">{{ $k->nama_kategori }}</td><td>{{ $k->kelompok_bmn }}</td>
                    <td>{{ $k->umur_ekonomis_tahun }} tahun</td><td>{{ $k->metode_penyusutan }}</td>
                    <td>{{ $k->aset_count }}</td>
                    <td class="tanpa-cetak">@can('delete', $k)@include('partials.konfirmasi-hapus', ['aksi' => route('kategori-aset.destroy', $k), 'nama' => $k->nama_kategori])@endcan</td></tr>
            @empty<tr><td colspan="7">@include('partials.kosong')</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    @can('create', App\Models\KategoriAset::class)
    <form method="POST" action="{{ route('kategori-aset.store') }}" class="kartu tanpa-cetak h-fit space-y-3 p-5">
        @csrf
        <h2 class="font-bold text-[#1e3a5f]">Tambah Kategori</h2>
        <div><label class="label">Kode Kategori *</label><input name="kode_kategori" required class="input"></div>
        <div><label class="label">Nama Kategori *</label><input name="nama_kategori" required class="input"></div>
        <div><label class="label">Kelompok BMN *</label>
            <select name="kelompok_bmn" required class="input">
                @foreach (['Tanah','Peralatan dan Mesin','Gedung dan Bangunan','Jalan Irigasi dan Jaringan','Aset Tetap Lainnya','Aset Tak Berwujud'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Umur Ekonomis (tahun) *</label><input type="number" name="umur_ekonomis_tahun" required min="0" class="input"></div>
        <div><label class="label">Metode Penyusutan *</label>
            <select name="metode_penyusutan" required class="input">
                @foreach (['Garis Lurus','Saldo Menurun','Tanpa Penyusutan'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
        <button class="btn-utama w-full justify-center">Simpan Kategori</button>
    </form>
    @endcan
</div>
@endsection
