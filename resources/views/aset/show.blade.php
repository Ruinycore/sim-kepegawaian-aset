@extends('layouts.app')
@section('judul', 'Detail Aset')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-[#1e3a5f]">{{ $aset->nama_aset }}</h1>
        <p class="font-mono text-xs text-slate-500">{{ $aset->kode_aset }} · Registrasi {{ $aset->nomor_registrasi ?? '-' }}</p>
    </div>
    <div class="flex flex-wrap gap-2 tanpa-cetak">
        <a href="{{ route('peminjaman.create', ['aset_id' => $aset->id]) }}" class="btn-aksen">Ajukan Peminjaman</a>
        <a href="{{ route('pemeliharaan.index', ['aset_id' => $aset->id]) }}" class="btn-netral">Laporkan Kerusakan</a>
        @can('update', $aset)
            <a href="{{ route('aset.edit', $aset) }}" class="btn-utama">Ubah</a>
            <form method="POST" action="{{ route('aset.penghapusan', $aset) }}" class="inline"
                  onsubmit="return confirm('Usulkan penghapusan {{ addslashes($aset->nama_aset) }}? Status aset menjadi Dihapuskan.')">
                @csrf<button class="btn-bahaya">Usulkan Penghapusan</button></form>
        @endcan
        <button onclick="window.print()" class="btn-netral">Cetak</button>
        <a href="{{ route('aset.index') }}" class="btn-netral">Kembali</a>
    </div>
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="space-y-4">
        <div class="kartu overflow-hidden">
            @if ($aset->foto_aset)<img src="{{ asset('storage/'.$aset->foto_aset) }}" class="h-52 w-full object-cover" alt="">
            @else<div class="flex h-52 items-center justify-center bg-[#1e3a5f] text-6xl font-bold text-teal-300">{{ mb_substr($aset->nama_aset, 0, 1) }}</div>@endif
            <div class="flex items-center gap-4 p-4">
                <div class="shrink-0">{!! $qr !!}</div>
                <div class="text-sm">
                    <p class="font-mono font-bold">{{ $aset->kode_aset }}</p>
                    <p class="text-slate-500">{{ $aset->unitKerja?->nama_unit }}</p>
                    <a href="{{ route('aset.label', $aset) }}" target="_blank" class="tanpa-cetak font-medium text-teal-700 hover:underline">Cetak label QR 5×3 cm</a>
                </div>
            </div>
        </div>
        <div class="kartu p-5">
            <h2 class="mb-3 font-bold text-[#1e3a5f]">Nilai Aset</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Nilai Perolehan</dt><dd class="font-medium">{{ $f::rupiah($aset->nilai_perolehan) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Penyusutan per Tahun</dt><dd>{{ $f::rupiah($aset->penyusutanPerTahun()) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Akumulasi Penyusutan</dt><dd>{{ $f::rupiah($aset->akumulasiPenyusutan()) }}</dd></div>
                <div class="flex justify-between border-t border-slate-100 pt-2"><dt class="font-semibold">Nilai Buku Saat Ini</dt><dd class="font-bold text-teal-700">{{ $f::rupiah($aset->hitungNilaiBuku()) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Umur Ekonomis</dt><dd>{{ $aset->kategori?->umur_ekonomis_tahun }} tahun ({{ $aset->kategori?->metode_penyusutan }})</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Sisa Umur Ekonomis</dt><dd>{{ $aset->sisaUmurEkonomis() }} tahun</dd></div>
            </dl>
        </div>
    </div>

    <div class="kartu p-5 lg:col-span-2" x-data="{ tab: 'data' }">
        <div class="tanpa-cetak mb-4 flex flex-wrap gap-1 border-b border-slate-200 pb-2 text-sm">
            @foreach (['data' => 'Data Teknis', 'peminjaman' => 'Riwayat Peminjaman', 'pemeliharaan' => 'Riwayat Pemeliharaan'] as $kunci => $label)
                <button @click="tab = '{{ $kunci }}'"
                    :class="tab === '{{ $kunci }}' ? 'bg-[#1e3a5f] text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-md px-3 py-1.5 font-medium">{{ $label }}</button>
            @endforeach
        </div>
        <div x-show="tab === 'data'">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-2.5 text-sm sm:grid-cols-2">
                @foreach ([
                    'Kategori' => $aset->kategori?->nama_kategori, 'Kelompok BMN' => $aset->kategori?->kelompok_bmn,
                    'Merk' => $aset->merk, 'Tipe/Model' => $aset->tipe_model, 'Nomor Seri' => $aset->nomor_seri,
                    'Tahun Perolehan' => $aset->tahun_perolehan, 'Tanggal Perolehan' => $f::tanggal($aset->tanggal_perolehan),
                    'Sumber Dana' => $aset->sumber_dana, 'Unit Kerja' => $aset->unitKerja?->nama_unit,
                    'Lokasi Detail' => $aset->lokasi_detail, 'Penanggung Jawab' => $aset->penanggungJawab?->nama_lengkap,
                    'Keterangan' => $aset->keterangan,
                ] as $label => $nilai)
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                    <dd class="mt-0.5">{{ $nilai ?: '-' }}</dd></div>
                @endforeach
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Kondisi / Status</dt>
                    <dd class="mt-1 flex gap-1.5">@include('partials.badge', ['status' => $aset->kondisi]) @include('partials.badge', ['status' => $aset->status_aset])</dd></div>
            </dl>
            @can('update', $aset)
            <form method="POST" action="{{ route('aset.mutasi-lokasi', $aset) }}"
                  class="tanpa-cetak mt-5 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 md:grid-cols-3">
                @csrf
                <div><label class="label">Mutasi Lokasi — Unit Tujuan</label>
                    <select name="unit_kerja_id" required class="input">
                        @foreach (\App\Models\UnitKerja::orderBy('nama_unit')->get() as $u)
                            <option value="{{ $u->id }}" @selected($aset->unit_kerja_id == $u->id)>{{ $u->nama_unit }}</option>@endforeach
                    </select></div>
                <div><label class="label">Lokasi Detail Baru</label><input name="lokasi_detail" value="{{ $aset->lokasi_detail }}" class="input"></div>
                <div class="flex items-end"><button class="btn-utama">Mutasi Lokasi</button></div>
            </form>
            @endcan
        </div>
        <div x-show="tab === 'peminjaman'" x-cloak class="overflow-x-auto">
            <table class="tabel-padat w-full">
                <thead><tr><th>Peminjam</th><th>Tanggal Pinjam</th><th>Rencana Kembali</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($aset->peminjaman as $p)
                    <tr><td>{{ $p->peminjam?->nama_lengkap }}</td><td>{{ $f::tanggal($p->tanggal_pinjam) }}</td>
                        <td>{{ $f::tanggal($p->tanggal_rencana_kembali) }}</td>
                        <td>@include('partials.badge', ['status' => $p->status_peminjaman])</td></tr>
                @empty<tr><td colspan="4">@include('partials.kosong', ['judul' => 'Belum ada riwayat peminjaman'])</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <div x-show="tab === 'pemeliharaan'" x-cloak class="overflow-x-auto">
            <table class="tabel-padat w-full">
                <thead><tr><th>Jenis</th><th>Mulai</th><th>Selesai</th><th>Biaya</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($aset->pemeliharaan as $p)
                    <tr><td>{{ $p->jenis_pemeliharaan }}</td><td>{{ $f::tanggal($p->tanggal_mulai) }}</td>
                        <td>{{ $f::tanggal($p->tanggal_selesai) }}</td><td>{{ $f::rupiah($p->biaya) }}</td>
                        <td>@include('partials.badge', ['status' => $p->status_pemeliharaan])</td></tr>
                @empty<tr><td colspan="5">@include('partials.kosong', ['judul' => 'Belum ada riwayat pemeliharaan'])</td></tr>@endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
