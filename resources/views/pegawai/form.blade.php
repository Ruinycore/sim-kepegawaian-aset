@extends('layouts.app')
@section('judul', $pegawai->exists ? 'Ubah Pegawai' : 'Tambah Pegawai')
@section('konten')
<h1 class="mb-4 text-xl font-bold text-[#1e3a5f]">{{ $pegawai->exists ? 'Ubah Data Pegawai' : 'Tambah Pegawai' }}</h1>
<form method="POST" enctype="multipart/form-data"
      action="{{ $pegawai->exists ? route('pegawai.update', $pegawai) : route('pegawai.store') }}"
      x-data="{ langkah: 1, fotoUrl: '{{ $pegawai->foto ? asset('storage/'.$pegawai->foto) : '' }}' }" class="kartu p-5">
    @csrf
    @if ($pegawai->exists) @method('PUT') @endif

    <ol class="mb-6 flex flex-wrap gap-2 text-sm">
        @foreach ([1 => 'Identitas', 2 => 'Kepegawaian', 3 => 'Pendidikan & Keuangan'] as $n => $label)
            <li><button type="button" @click="langkah = {{ $n }}"
                :class="langkah === {{ $n }} ? 'bg-[#1e3a5f] text-white' : 'bg-slate-100 text-slate-600'"
                class="rounded-full px-4 py-1.5 font-medium">{{ $n }}. {{ $label }}</button></li>
        @endforeach
    </ol>

    {{-- Langkah 1: Identitas --}}
    <div x-show="langkah === 1" class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div><label class="label">NIP (18 digit) *</label><input name="nip" required maxlength="18" value="{{ old('nip', $pegawai->nip) }}" class="input font-mono"></div>
        <div><label class="label">Nama Lengkap *</label><input name="nama_lengkap" required value="{{ old('nama_lengkap', $pegawai->nama_lengkap) }}" class="input"></div>
        <div><label class="label">Gelar Depan</label><input name="gelar_depan" value="{{ old('gelar_depan', $pegawai->gelar_depan) }}" class="input"></div>
        <div><label class="label">Gelar Belakang</label><input name="gelar_belakang" value="{{ old('gelar_belakang', $pegawai->gelar_belakang) }}" class="input"></div>
        <div><label class="label">NIK (16 digit)</label><input name="nik" maxlength="16" value="{{ old('nik', $pegawai->nik) }}" class="input font-mono"></div>
        <div><label class="label">Tempat Lahir</label><input name="tempat_lahir" value="{{ old('tempat_lahir', $pegawai->tempat_lahir) }}" class="input"></div>
        <div><label class="label">Tanggal Lahir *</label><input type="date" name="tanggal_lahir" required max="{{ today()->toDateString() }}" value="{{ old('tanggal_lahir', $pegawai->tanggal_lahir?->format('Y-m-d')) }}" class="input"></div>
        <div><label class="label">Jenis Kelamin</label>
            <select name="jenis_kelamin" class="input"><option value="">—</option>
                @foreach (['Laki-laki','Perempuan'] as $o)<option @selected(old('jenis_kelamin', $pegawai->jenis_kelamin) === $o)>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Agama</label>
            <select name="agama" class="input"><option value="">—</option>
                @foreach (['Islam','Kristen','Katolik','Hindu','Buddha','Khonghucu'] as $o)<option @selected(old('agama', $pegawai->agama) === $o)>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Status Pernikahan</label>
            <select name="status_pernikahan" class="input"><option value="">—</option>
                @foreach (['Belum Kawin','Kawin','Cerai Hidup','Cerai Mati'] as $o)<option @selected(old('status_pernikahan', $pegawai->status_pernikahan) === $o)>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $pegawai->email) }}" class="input"></div>
        <div><label class="label">Nomor HP</label><input name="no_hp" value="{{ old('no_hp', $pegawai->no_hp) }}" class="input"></div>
        <div class="md:col-span-2"><label class="label">Alamat</label><textarea name="alamat" rows="2" class="input">{{ old('alamat', $pegawai->alamat) }}</textarea></div>
        <div>
            <label class="label">Foto (JPG/PNG, maks 5 MB)</label>
            <input type="file" name="foto" accept=".jpg,.jpeg,.png" class="input"
                   @change="fotoUrl = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : fotoUrl">
            <img x-show="fotoUrl" :src="fotoUrl" class="mt-2 h-24 w-24 rounded-lg object-cover" alt="Pratinjau foto">
        </div>
    </div>

    {{-- Langkah 2: Kepegawaian --}}
    <div x-show="langkah === 2" x-cloak class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div><label class="label">Unit Kerja *</label>
            <select name="unit_kerja_id" required class="input"><option value="">— Pilih —</option>
                @foreach ($unitKerja as $u)<option value="{{ $u->id }}" @selected(old('unit_kerja_id', $pegawai->unit_kerja_id) == $u->id)>{{ $u->nama_unit }}</option>@endforeach</select></div>
        <div><label class="label">Jabatan *</label>
            <select name="jabatan_id" required class="input"><option value="">— Pilih —</option>
                @foreach ($jabatan as $j)<option value="{{ $j->id }}" @selected(old('jabatan_id', $pegawai->jabatan_id) == $j->id)>{{ $j->nama_jabatan }}</option>@endforeach</select></div>
        <div><label class="label">Status Kepegawaian *</label>
            <select name="status_kepegawaian" required class="input">
                @foreach (['PNS','PPPK','Honorer','Kontrak'] as $o)<option @selected(old('status_kepegawaian', $pegawai->status_kepegawaian ?? 'PNS') === $o)>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Golongan</label>
            <select name="golongan" class="input"><option value="">—</option>
                @foreach (['I/a','I/b','I/c','I/d','II/a','II/b','II/c','II/d','III/a','III/b','III/c','III/d','IV/a','IV/b','IV/c','IV/d','IV/e'] as $o)
                    <option @selected(old('golongan', $pegawai->golongan) === $o)>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Pangkat</label><input name="pangkat" value="{{ old('pangkat', $pegawai->pangkat) }}" class="input"></div>
        <div><label class="label">Status Aktif *</label>
            <select name="status_aktif" required class="input">
                @foreach (['Aktif','Cuti','Tugas Belajar','Pensiun','Mutasi Keluar','Nonaktif'] as $o)<option @selected(old('status_aktif', $pegawai->status_aktif ?? 'Aktif') === $o)>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">TMT CPNS</label><input type="date" name="tmt_cpns" value="{{ old('tmt_cpns', $pegawai->tmt_cpns?->format('Y-m-d')) }}" class="input"></div>
        <div><label class="label">TMT PNS</label><input type="date" name="tmt_pns" value="{{ old('tmt_pns', $pegawai->tmt_pns?->format('Y-m-d')) }}" class="input"></div>
        <div><label class="label">TMT Golongan</label><input type="date" name="tmt_golongan" value="{{ old('tmt_golongan', $pegawai->tmt_golongan?->format('Y-m-d')) }}" class="input"></div>
        <p class="text-xs text-slate-500 md:col-span-3">Masa kerja dihitung otomatis dari TMT CPNS. Tanggal pensiun dihitung otomatis: usia 58 tahun (Pelaksana/Fungsional) atau 60 tahun (Struktural eselon II ke atas).</p>
    </div>

    {{-- Langkah 3: Pendidikan & Keuangan --}}
    <div x-show="langkah === 3" x-cloak class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div><label class="label">Pendidikan Terakhir</label>
            <select name="pendidikan_terakhir" class="input"><option value="">—</option>
                @foreach (['SD','SMP','SMA/SMK','D1','D2','D3','D4','S1','S2','S3'] as $o)<option @selected(old('pendidikan_terakhir', $pegawai->pendidikan_terakhir) === $o)>{{ $o }}</option>@endforeach</select></div>
        <div><label class="label">Jurusan</label><input name="jurusan" value="{{ old('jurusan', $pegawai->jurusan) }}" class="input"></div>
        <div><label class="label">Nama Institusi</label><input name="nama_institusi" value="{{ old('nama_institusi', $pegawai->nama_institusi) }}" class="input"></div>
        <div><label class="label">Tahun Lulus</label><input type="number" name="tahun_lulus" value="{{ old('tahun_lulus', $pegawai->tahun_lulus) }}" class="input"></div>
        <div><label class="label">NPWP</label><input name="npwp" value="{{ old('npwp', $pegawai->npwp) }}" class="input"></div>
        <div><label class="label">Nama Bank</label><input name="nama_bank" value="{{ old('nama_bank', $pegawai->nama_bank) }}" class="input"></div>
        <div><label class="label">Nomor Rekening</label><input name="nomor_rekening" value="{{ old('nomor_rekening', $pegawai->nomor_rekening) }}" class="input"></div>
    </div>

    <div class="mt-6 flex justify-between border-t border-slate-100 pt-4">
        <button type="button" x-show="langkah > 1" @click="langkah--" class="btn-netral">← Sebelumnya</button>
        <span x-show="langkah === 1"></span>
        <div class="flex gap-2">
            <a href="{{ route('pegawai.index') }}" class="btn-netral">Batal</a>
            <button type="button" x-show="langkah < 3" @click="langkah++" class="btn-utama">Berikutnya →</button>
            <button type="submit" x-show="langkah === 3" x-cloak class="btn-aksen">Simpan Data Pegawai</button>
        </div>
    </div>
</form>
@endsection
