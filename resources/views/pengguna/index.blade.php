@extends('layouts.app')
@section('judul', 'Manajemen Pengguna')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Manajemen Pengguna</h1>
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="kartu overflow-x-auto lg:col-span-2">
        <table class="tabel-padat w-full">
            <thead><tr><th>Nama</th><th>Peran</th><th>Unit Kerja</th><th>Pegawai Terkait</th><th>Status</th><th>Akses Terakhir</th><th class="tanpa-cetak">Ubah</th></tr></thead>
            <tbody>
            @forelse ($pengguna as $u)
                <tr>
                    <td class="font-medium">{{ $u->name }}<span class="block text-xs font-normal text-slate-400">{{ $u->email }}</span></td>
                    <td><span class="badge bg-sky-100 text-sky-800">{{ $u->peran_aplikasi->value }}</span></td>
                    <td>{{ $u->unitKerja?->nama_unit ?? '-' }}</td>
                    <td>{{ $u->pegawai?->nama_lengkap ?? '-' }}</td>
                    <td>@if ($u->akun_aktif)<span class="badge bg-emerald-100 text-emerald-800">Aktif</span>@else<span class="badge bg-red-100 text-red-800">Nonaktif</span>@endif</td>
                    <td>{{ \App\Support\Format::tanggalWaktu($u->terakhir_akses_at) }}</td>
                    <td class="tanpa-cetak">
                        <details>
                            <summary class="cursor-pointer font-medium text-teal-700">Ubah</summary>
                            <form method="POST" action="{{ route('pengguna.update', $u) }}" class="mt-2 w-64 space-y-2 rounded-md border border-slate-200 p-3">
                                @csrf @method('PUT')
                                <input name="name" required value="{{ $u->name }}" class="input" placeholder="Nama">
                                <input name="email" type="email" required value="{{ $u->email }}" class="input" placeholder="Email">
                                <input name="password" type="password" class="input" placeholder="Kata sandi baru (kosongkan bila tetap)">
                                <select name="peran_aplikasi" required class="input">
                                    @foreach ($peran as $r)<option value="{{ $r->value }}" @selected($u->peran_aplikasi === $r)>{{ $r->value }}</option>@endforeach</select>
                                <select name="unit_kerja_id" class="input"><option value="">— Unit —</option>
                                    @foreach ($unitKerja as $uk)<option value="{{ $uk->id }}" @selected($u->unit_kerja_id == $uk->id)>{{ $uk->nama_unit }}</option>@endforeach</select>
                                <select name="pegawai_id" class="input"><option value="">— Pegawai terkait —</option>
                                    @foreach ($pegawai as $p)<option value="{{ $p->id }}" @selected($u->pegawai_id == $p->id)>{{ $p->nama_lengkap }}</option>@endforeach</select>
                                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="akun_aktif" value="1" @checked($u->akun_aktif)> Akun aktif</label>
                                <button class="btn-utama w-full justify-center">Simpan</button>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty<tr><td colspan="7">@include('partials.kosong')</td></tr>@endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $pengguna->links() }}</div>
    </div>
    <form method="POST" action="{{ route('pengguna.store') }}" class="kartu tanpa-cetak h-fit space-y-3 p-5">
        @csrf
        <h2 class="font-bold text-[#1e3a5f]">Buat Akun Baru</h2>
        <div><label class="label">Nama *</label><input name="name" required class="input"></div>
        <div><label class="label">Email *</label><input name="email" type="email" required class="input"></div>
        <div><label class="label">Kata Sandi * (min 8)</label><input name="password" type="password" required class="input"></div>
        <div><label class="label">Peran *</label>
            <select name="peran_aplikasi" required class="input">
                @foreach ($peran as $r)<option value="{{ $r->value }}">{{ $r->value }}</option>@endforeach</select></div>
        <div><label class="label">Unit Kerja</label>
            <select name="unit_kerja_id" class="input"><option value="">—</option>
                @foreach ($unitKerja as $uk)<option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>@endforeach</select></div>
        <div><label class="label">Pegawai Terkait</label>
            <select name="pegawai_id" class="input"><option value="">—</option>
                @foreach ($pegawai as $p)<option value="{{ $p->id }}">{{ $p->nama_lengkap }}</option>@endforeach</select></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="akun_aktif" value="1" checked> Akun aktif</label>
        <button class="btn-utama w-full justify-center">Buat Akun</button>
    </form>
</div>
@endsection
