@extends('layouts.app')
@section('judul', 'Pemeliharaan Aset')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Pemeliharaan Aset</h1>

<div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <div class="kartu p-5">
        <h2 class="mb-3 font-bold text-[#1e3a5f]">Rekap Biaya per Unit Kerja</h2>
        <table class="tabel-padat w-full"><thead><tr><th>Unit Kerja</th><th>Jumlah</th><th class="text-right">Total Biaya</th></tr></thead>
            <tbody>@forelse ($rekapUnit as $r)<tr><td>{{ $r->nama_unit }}</td><td>{{ $r->jumlah }}</td><td class="text-right">{{ $f::rupiah($r->total) }}</td></tr>
            @empty<tr><td colspan="3">@include('partials.kosong')</td></tr>@endforelse</tbody></table>
    </div>
    <div class="kartu p-5">
        <h2 class="mb-3 font-bold text-[#1e3a5f]">Rekap Biaya per Kategori Aset</h2>
        <table class="tabel-padat w-full"><thead><tr><th>Kategori</th><th>Jumlah</th><th class="text-right">Total Biaya</th></tr></thead>
            <tbody>@forelse ($rekapKategori as $r)<tr><td>{{ $r->nama_kategori }}</td><td>{{ $r->jumlah }}</td><td class="text-right">{{ $f::rupiah($r->total) }}</td></tr>
            @empty<tr><td colspan="3">@include('partials.kosong')</td></tr>@endforelse</tbody></table>
    </div>
</div>

<div class="kartu mb-4 p-5" x-data="{ tampilan: 'daftar' }">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-bold text-[#1e3a5f]">Jadwal Pemeliharaan</h2>
        <div class="flex gap-2 tanpa-cetak">
            <button @click="tampilan = 'daftar'" :class="tampilan === 'daftar' ? 'btn-utama' : 'btn-netral'">Daftar</button>
            <button @click="tampilan = 'kalender'" :class="tampilan === 'kalender' ? 'btn-utama' : 'btn-netral'">Kalender</button>
        </div>
    </div>
    <div x-show="tampilan === 'daftar'" class="overflow-x-auto">
        <table class="tabel-padat w-full">
            <thead><tr><th>Aset</th><th>Jenis</th><th>Mulai</th><th>Selesai</th><th>Vendor</th><th class="text-right">Biaya</th><th>Status</th><th class="tanpa-cetak">Aksi</th></tr></thead>
            <tbody>
            @forelse ($pemeliharaan as $p)
                <tr><td class="font-medium">{{ $p->aset?->nama_aset }}<span class="block text-xs font-normal text-slate-400">{{ $p->deskripsi_kerusakan }}</span></td>
                    <td>{{ $p->jenis_pemeliharaan }}</td><td>{{ $f::tanggal($p->tanggal_mulai) }}</td>
                    <td>{{ $f::tanggal($p->tanggal_selesai) }}</td><td>{{ $p->nama_vendor ?? '-' }}</td>
                    <td class="text-right">{{ $f::rupiah($p->biaya) }}</td>
                    <td>@include('partials.badge', ['status' => $p->status_pemeliharaan])</td>
                    <td class="tanpa-cetak whitespace-nowrap">
                        @can('update', $p)
                            @if ($p->status_pemeliharaan === 'Dijadwalkan')
                                <form method="POST" action="{{ route('pemeliharaan.update', $p) }}" class="inline">@csrf @method('PUT')
                                    <input type="hidden" name="aset_id" value="{{ $p->aset_id }}">
                                    <input type="hidden" name="jenis_pemeliharaan" value="{{ $p->jenis_pemeliharaan }}">
                                    <input type="hidden" name="sumber_dana" value="{{ $p->sumber_dana }}">
                                    <input type="hidden" name="status_pemeliharaan" value="Sedang Dikerjakan">
                                    <button class="font-medium text-teal-700 hover:underline">Mulai Kerjakan</button></form>
                            @elseif ($p->status_pemeliharaan === 'Sedang Dikerjakan')
                                <form method="POST" action="{{ route('pemeliharaan.update', $p) }}" class="inline">@csrf @method('PUT')
                                    <input type="hidden" name="aset_id" value="{{ $p->aset_id }}">
                                    <input type="hidden" name="jenis_pemeliharaan" value="{{ $p->jenis_pemeliharaan }}">
                                    <input type="hidden" name="sumber_dana" value="{{ $p->sumber_dana }}">
                                    <input type="hidden" name="status_pemeliharaan" value="Selesai">
                                    <input type="hidden" name="tanggal_selesai" value="{{ today()->toDateString() }}">
                                    <button class="font-medium text-teal-700 hover:underline">Selesaikan</button></form>
                            @endif
                        @endcan
                        @can('delete', $p)<span class="ml-2">@include('partials.konfirmasi-hapus', ['aksi' => route('pemeliharaan.destroy', $p), 'nama' => 'pemeliharaan '.$p->aset?->nama_aset])</span>@endcan
                    </td></tr>
            @empty<tr><td colspan="8">@include('partials.kosong', ['judul' => 'Belum ada pemeliharaan'])</td></tr>@endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $pemeliharaan->links() }}</div>
    </div>
    <div x-show="tampilan === 'kalender'" x-cloak>
        <form method="GET" class="tanpa-cetak mb-3 flex items-end gap-2">
            <div><label class="label">Bulan</label><input type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" class="input"></div>
            <button class="btn-utama">Tampilkan</button>
        </form>
        <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-slate-500">
            @foreach (['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $h)<div class="py-1">{{ $h }}</div>@endforeach
        </div>
        <div class="grid grid-cols-7 gap-1">
            @php $awal = $bulan->copy()->startOfMonth(); $geser = $awal->dayOfWeekIso - 1; @endphp
            @for ($i = 0; $i < $geser; $i++)<div></div>@endfor
            @for ($d = 1; $d <= $bulan->daysInMonth; $d++)
                @php $tgl = $bulan->copy()->day($d); $jadwal = $kalender->filter(fn ($p) => $p->tanggal_mulai?->isSameDay($tgl)); @endphp
                <div class="min-h-20 rounded-md border {{ $tgl->isToday() ? 'border-teal-600 bg-teal-50' : 'border-slate-200' }} p-1.5 text-left">
                    <p class="text-xs font-semibold">{{ $d }}</p>
                    @foreach ($jadwal as $p)
                        <p class="mt-1 rounded bg-[#1e3a5f] px-1.5 py-0.5 text-[10px] leading-tight text-white">{{ $p->jenis_pemeliharaan }}: {{ $p->aset?->nama_aset }}</p>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>
</div>

@can('create', App\Models\PemeliharaanAset::class)
<form method="POST" action="{{ route('pemeliharaan.store') }}" enctype="multipart/form-data"
      class="kartu tanpa-cetak grid grid-cols-1 gap-4 p-5 md:grid-cols-3">
    @csrf
    <h2 class="font-bold text-[#1e3a5f] md:col-span-3">Catat Pemeliharaan / Laporkan Kerusakan</h2>
    <div><label class="label">Aset *</label>
        <select name="aset_id" required class="input"><option value="">— Pilih aset —</option>
            @foreach ($aset as $a)<option value="{{ $a->id }}" @selected($asetTerpilih == $a->id)>{{ $a->kode_aset }} — {{ $a->nama_aset }}</option>@endforeach</select></div>
    <div><label class="label">Jenis *</label>
        <select name="jenis_pemeliharaan" required class="input">
            @foreach (['Preventif','Korektif','Kalibrasi'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Status *</label>
        <select name="status_pemeliharaan" required class="input">
            @foreach (['Dijadwalkan','Sedang Dikerjakan','Selesai','Dibatalkan'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Tanggal Mulai</label><input type="date" name="tanggal_mulai" class="input"></div>
    <div><label class="label">Tanggal Selesai</label><input type="date" name="tanggal_selesai" class="input"></div>
    <div><label class="label">Nama Vendor</label><input name="nama_vendor" class="input"></div>
    <div><label class="label">Biaya (Rp)</label><input type="number" name="biaya" min="0" step="any" class="input"></div>
    <div><label class="label">Sumber Dana *</label>
        <select name="sumber_dana" required class="input">
            @foreach (['APBN','APBD','Hibah','Swadaya'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Berkas Bukti (PDF/JPG/PNG, maks 5 MB)</label><input type="file" name="file_bukti" accept=".pdf,.jpg,.jpeg,.png" class="input"></div>
    <div class="md:col-span-3"><label class="label">Deskripsi Kerusakan</label><textarea name="deskripsi_kerusakan" rows="2" class="input"></textarea></div>
    <div class="md:col-span-3"><label class="label">Tindakan Perbaikan</label><textarea name="tindakan_perbaikan" rows="2" class="input"></textarea></div>
    <div><button class="btn-aksen">Simpan Pemeliharaan</button></div>
</form>
@endcan
@endsection
