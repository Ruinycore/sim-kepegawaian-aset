@extends('layouts.app')
@section('judul', 'Unit Kerja')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Struktur Unit Kerja</h1>
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <ul class="space-y-2">
            @forelse ($pohon as $unit)
                @include('unit-kerja.simpul', ['unit' => $unit])
            @empty
                @include('partials.kosong', ['judul' => 'Belum ada unit kerja'])
            @endforelse
        </ul>
    </div>
    @can('create', App\Models\UnitKerja::class)
    <form method="POST" action="{{ route('unit-kerja.store') }}" class="kartu tanpa-cetak h-fit space-y-3 p-5"
          x-data="{ induk: '', namaInduk: '' }"
          @tambah-sub.window="induk = $event.detail.induk; namaInduk = $event.detail.nama">
        @csrf
        <h2 class="font-bold text-[#1e3a5f]">Tambah Unit Kerja</h2>
        <p x-show="namaInduk" x-cloak class="rounded bg-teal-50 px-3 py-2 text-xs text-teal-800">Sub-unit dari: <strong x-text="namaInduk"></strong></p>
        <div><label class="label">Kode Unit *</label><input name="kode_unit" required class="input"></div>
        <div><label class="label">Nama Unit *</label><input name="nama_unit" required class="input"></div>
        <div><label class="label">Unit Induk</label>
            <select name="parent_unit_id" x-model="induk" class="input"><option value="">— Unit teratas —</option>
                @foreach ($semuaUnit as $u)<option value="{{ $u->id }}">{{ $u->nama_unit }}</option>@endforeach</select></div>
        <div><label class="label">Tipe Unit *</label>
            <select name="tipe_unit" required class="input">
                @foreach (['Direktorat','Bagian','Subbagian','Seksi','UPT'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Kepala Unit</label>
            <select name="kepala_unit_id" class="input"><option value="">—</option>
                @foreach ($pegawai as $p)<option value="{{ $p->id }}">{{ $p->nama_lengkap }}</option>@endforeach</select></div>
        <div><label class="label">Lokasi</label><input name="lokasi" class="input"></div>
        <button class="btn-utama w-full justify-center">Simpan Unit Kerja</button>
    </form>
    @endcan
</div>
@endsection
