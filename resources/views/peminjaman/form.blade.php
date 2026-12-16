@extends('layouts.app')
@section('judul', 'Ajukan Peminjaman')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">Ajukan Peminjaman Aset</h1>
<form method="POST" action="{{ route('peminjaman.store') }}" class="kartu grid grid-cols-1 gap-4 p-5 md:grid-cols-2">
    @csrf
    <div><label class="label">Aset (hanya yang Tersedia) *</label>
        <select name="aset_id" required class="input"><option value="">— Pilih aset —</option>
            @foreach ($asetTersedia as $a)
                <option value="{{ $a->id }}" @selected($asetTerpilih == $a->id)>{{ $a->kode_aset }} — {{ $a->nama_aset }} ({{ $a->kondisi }})</option>
            @endforeach</select></div>
    <div><label class="label">Peminjam *</label>
        <select name="peminjam_id" required class="input" @disabled(auth()->user()->isPegawai())>
            @foreach ($pegawai as $p)
                <option value="{{ $p->id }}" @selected(auth()->user()->pegawai_id == $p->id)>{{ $p->nama_lengkap }}</option>
            @endforeach</select>
        @if (auth()->user()->isPegawai())<input type="hidden" name="peminjam_id" value="{{ auth()->user()->pegawai_id }}">@endif
    </div>
    <div><label class="label">Tanggal Pinjam *</label><input type="date" name="tanggal_pinjam" required value="{{ today()->toDateString() }}" class="input"></div>
    <div><label class="label">Tanggal Rencana Kembali *</label><input type="date" name="tanggal_rencana_kembali" required class="input"></div>
    <div><label class="label">Kondisi Saat Pinjam *</label>
        <select name="kondisi_saat_pinjam" required class="input">
            @foreach (['Baik','Rusak Ringan','Rusak Berat'] as $o)<option>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Catatan</label><input name="catatan" class="input"></div>
    <div class="md:col-span-2"><label class="label">Keperluan *</label><textarea name="keperluan" required rows="3" class="input"></textarea></div>
    <div class="flex gap-2 md:col-span-2">
        <button class="btn-aksen">Kirim Pengajuan</button>
        <a href="{{ route('peminjaman.index') }}" class="btn-netral">Batal</a>
    </div>
</form>
@endsection
