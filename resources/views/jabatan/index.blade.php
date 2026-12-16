@extends('layouts.app')
@section('judul', 'Jabatan')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Jabatan dan Formasi</h1>
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="kartu overflow-x-auto lg:col-span-2">
        <table class="tabel-padat w-full">
            <thead><tr><th>Kode</th><th>Nama Jabatan</th><th>Jenis</th><th>Eselon</th><th>Kuota</th><th>Terisi</th><th>Sisa Formasi</th><th class="tanpa-cetak">Aksi</th></tr></thead>
            <tbody>
            @forelse ($jabatan as $j)
                <tr>
                    <td class="font-mono text-xs">{{ $j->kode_jabatan }}</td>
                    <td class="font-medium">{{ $j->nama_jabatan }}</td>
                    <td>{{ $j->jenis_jabatan }}</td><td>{{ $j->eselon }}</td>
                    <td>{{ $j->kuota_formasi }}</td><td>{{ $j->terisi }}</td>
                    <td>@if ($j->terisi > $j->kuota_formasi)
                            <span class="badge bg-red-600 text-white">Melebihi kuota ({{ $j->kuota_formasi - $j->terisi }})</span>
                        @else{{ $j->kuota_formasi - $j->terisi }}@endif</td>
                    <td class="tanpa-cetak">@can('delete', $j)@include('partials.konfirmasi-hapus', ['aksi' => route('jabatan.destroy', $j), 'nama' => $j->nama_jabatan])@endcan</td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.kosong')</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @can('create', App\Models\Jabatan::class)
    <form method="POST" action="{{ route('jabatan.store') }}" class="kartu tanpa-cetak h-fit space-y-3 p-5">
        @csrf
        <h2 class="font-bold text-[#1e3a5f]">Tambah Jabatan</h2>
        <div><label class="label">Kode Jabatan *</label><input name="kode_jabatan" required class="input"></div>
        <div><label class="label">Nama Jabatan *</label><input name="nama_jabatan" required class="input"></div>
        <div><label class="label">Jenis *</label>
            <select name="jenis_jabatan" required class="input">
                @foreach (['Struktural','Fungsional','Pelaksana'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Eselon *</label>
            <select name="eselon" required class="input">
                @foreach (['I.a','I.b','II.a','II.b','III.a','III.b','IV.a','IV.b','Non-Eselon'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Kuota Formasi *</label><input type="number" name="kuota_formasi" required min="0" class="input"></div>
        <div><label class="label">Tunjangan Jabatan (Rp)</label><input type="number" name="tunjangan_jabatan" min="0" class="input"></div>
        <div><label class="label">Deskripsi Tugas</label><textarea name="deskripsi_tugas" rows="2" class="input"></textarea></div>
        <button class="btn-utama w-full justify-center">Simpan Jabatan</button>
    </form>
    @endcan
</div>
@endsection
