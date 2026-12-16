@extends('layouts.app')
@section('judul', 'Log Audit')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Log Audit</h1>
<form method="GET" class="kartu tanpa-cetak mb-4 grid grid-cols-2 gap-3 p-4 md:grid-cols-3 xl:grid-cols-6">
    <div><label class="label">Pencarian bebas</label><input name="cari" value="{{ request('cari') }}" class="input"></div>
    <div><label class="label">Pengguna (email)</label><input name="pengguna" value="{{ request('pengguna') }}" class="input"></div>
    <div><label class="label">Aksi</label>
        <select name="aksi" class="input"><option value="">Semua</option>
            @foreach (['Buat','Ubah','Hapus','Lihat Detail','Ekspor','Setujui','Tolak','Masuk','Keluar'] as $o)
                <option @selected(request('aksi') === $o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Entitas</label>
        <select name="entitas" class="input"><option value="">Semua</option>
            @foreach ($entitas as $e)<option @selected(request('entitas') === $e)>{{ $e }}</option>@endforeach</select></div>
    <div><label class="label">Dari</label><input type="date" name="dari" value="{{ request('dari') }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="sampai" value="{{ request('sampai') }}" class="input"></div>
    <div class="col-span-2 flex gap-2 md:col-span-3 xl:col-span-6">
        <button class="btn-utama">Terapkan Filter</button>
        <a href="{{ route('audit.index') }}" class="btn-netral">Atur Ulang</a>
        <a href="{{ route('audit.ekspor', request()->query()) }}" class="btn-aksen ml-auto">Ekspor ke Excel</a>
    </div>
</form>
<div class="kartu overflow-x-auto">
    <table class="tabel-padat w-full">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Peran</th><th>Aksi</th><th>Entitas</th><th>Ringkasan</th><th>Perubahan</th></tr></thead>
        <tbody>
        @forelse ($log as $l)
            <tr>
                <td class="whitespace-nowrap">{{ \App\Support\Format::tanggalWaktu($l->waktu) }}</td>
                <td>{{ $l->nama_pengguna }}<span class="block text-xs text-slate-400">{{ $l->email_pengguna }}</span></td>
                <td>{{ $l->peran ?? '-' }}</td>
                <td><span class="badge {{ ['Buat'=>'bg-emerald-100 text-emerald-800','Ubah'=>'bg-sky-100 text-sky-800','Hapus'=>'bg-red-100 text-red-800','Setujui'=>'bg-emerald-100 text-emerald-800','Tolak'=>'bg-red-100 text-red-800','Ekspor'=>'bg-amber-100 text-amber-800'][$l->aksi] ?? 'bg-slate-100 text-slate-700' }}">{{ $l->aksi }}</span></td>
                <td>{{ $l->nama_entitas }}<span class="block text-xs text-slate-400">#{{ $l->id_record }}</span></td>
                <td>{{ $l->ringkasan_record }}</td>
                <td class="max-w-xs text-xs">
                    @if ($l->data_sebelum || $l->data_sesudah)
                        <details><summary class="cursor-pointer font-medium text-teal-700">Lihat</summary>
                            @if ($l->data_sebelum)<p class="mt-1 break-all"><strong>Sebelum:</strong> {{ $l->data_sebelum }}</p>@endif
                            @if ($l->data_sesudah)<p class="mt-1 break-all"><strong>Sesudah:</strong> {{ $l->data_sesudah }}</p>@endif
                        </details>
                    @else-@endif
                </td>
            </tr>
        @empty<tr><td colspan="7">@include('partials.kosong', ['judul' => 'Tidak ada log yang sesuai filter'])</td></tr>@endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $log->links() }}</div>
@endsection
