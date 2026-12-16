@extends('layouts.app')
@section('judul', $aset->exists ? 'Ubah Aset' : 'Tambah Aset')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">{{ $aset->exists ? 'Ubah Data Aset' : 'Tambah Aset' }}</h1>
<form method="POST" enctype="multipart/form-data"
      action="{{ $aset->exists ? route('aset.update', $aset) : route('aset.store') }}"
      x-data="{ fotoUrl: '{{ $aset->foto_aset ? asset('storage/'.$aset->foto_aset) : '' }}' }"
      class="kartu grid grid-cols-1 gap-4 p-5 md:grid-cols-3">
    @csrf
    @if ($aset->exists) @method('PUT') @endif
    <div><label class="label">Kode Aset *</label><input name="kode_aset" required value="{{ old('kode_aset', $aset->kode_aset) }}" class="input font-mono"></div>
    <div><label class="label">Nomor Registrasi</label><input name="nomor_registrasi" value="{{ old('nomor_registrasi', $aset->nomor_registrasi) }}" class="input"></div>
    <div><label class="label">Nama Aset *</label><input name="nama_aset" required value="{{ old('nama_aset', $aset->nama_aset) }}" class="input"></div>
    <div><label class="label">Kategori *</label>
        <select name="kategori_id" required class="input"><option value="">— Pilih —</option>
            @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(old('kategori_id', $aset->kategori_id) == $k->id)>{{ $k->nama_kategori }} ({{ $k->kelompok_bmn }})</option>@endforeach</select></div>
    <div><label class="label">Merk</label><input name="merk" value="{{ old('merk', $aset->merk) }}" class="input"></div>
    <div><label class="label">Tipe/Model</label><input name="tipe_model" value="{{ old('tipe_model', $aset->tipe_model) }}" class="input"></div>
    <div><label class="label">Nomor Seri</label><input name="nomor_seri" value="{{ old('nomor_seri', $aset->nomor_seri) }}" class="input"></div>
    <div><label class="label">Tanggal Perolehan</label><input type="date" name="tanggal_perolehan" value="{{ old('tanggal_perolehan', $aset->tanggal_perolehan?->format('Y-m-d')) }}" class="input"></div>
    <div><label class="label">Tahun Perolehan</label><input type="number" name="tahun_perolehan" value="{{ old('tahun_perolehan', $aset->tahun_perolehan) }}" class="input"></div>
    <div><label class="label">Sumber Dana *</label>
        <select name="sumber_dana" required class="input">
            @foreach (['APBN','APBD','Hibah','Swadaya','Lainnya'] as $o)<option @selected(old('sumber_dana', $aset->sumber_dana ?? 'APBN') === $o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Nilai Perolehan (Rp) *</label><input type="number" name="nilai_perolehan" required min="0" step="any" value="{{ old('nilai_perolehan', $aset->nilai_perolehan) }}" class="input"></div>
    <div><label class="label">Kondisi *</label>
        <select name="kondisi" required class="input">
            @foreach (['Baik','Rusak Ringan','Rusak Berat'] as $o)<option @selected(old('kondisi', $aset->kondisi ?? 'Baik') === $o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Status Aset *</label>
        <select name="status_aset" required class="input">
            @foreach (['Tersedia','Digunakan','Dipinjam','Dalam Perbaikan','Dihapuskan'] as $o)<option @selected(old('status_aset', $aset->status_aset ?? 'Tersedia') === $o)>{{ $o }}</option>@endforeach</select></div>
    <div><label class="label">Unit Kerja *</label>
        <select name="unit_kerja_id" required class="input"><option value="">— Pilih —</option>
            @foreach ($unitKerja as $u)<option value="{{ $u->id }}" @selected(old('unit_kerja_id', $aset->unit_kerja_id) == $u->id)>{{ $u->nama_unit }}</option>@endforeach</select></div>
    <div><label class="label">Lokasi Detail</label><input name="lokasi_detail" placeholder="Gedung A Lantai 2 Ruang 201" value="{{ old('lokasi_detail', $aset->lokasi_detail) }}" class="input"></div>
    <div><label class="label">Penanggung Jawab</label>
        <select name="penanggung_jawab_id" class="input"><option value="">—</option>
            @foreach ($pegawai as $p)<option value="{{ $p->id }}" @selected(old('penanggung_jawab_id', $aset->penanggung_jawab_id) == $p->id)>{{ $p->nama_lengkap }}</option>@endforeach</select></div>
    <div>
        <label class="label">Foto Aset (JPG/PNG, maks 5 MB)</label>
        <input type="file" name="foto_aset" accept=".jpg,.jpeg,.png" class="input"
               @change="fotoUrl = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : fotoUrl">
        <img x-show="fotoUrl" :src="fotoUrl" class="mt-2 h-24 rounded-lg object-cover" alt="Pratinjau foto aset">
    </div>
    <div class="md:col-span-2"><label class="label">Keterangan</label><textarea name="keterangan" rows="2" class="input">{{ old('keterangan', $aset->keterangan) }}</textarea></div>
    <div class="flex gap-2 border-t border-slate-100 pt-4 md:col-span-3">
        <button class="btn-aksen">Simpan Aset</button>
        <a href="{{ route('aset.index') }}" class="btn-netral">Batal</a>
    </div>
</form>
@endsection
