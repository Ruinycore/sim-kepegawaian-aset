@extends('layouts.app')
@section('judul', 'Detail Pegawai')
@section('konten')
@php $f = \App\Support\Format::class; @endphp
<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    {{-- Kartu profil --}}
    <div class="kartu h-fit p-5 text-center">
        @if ($pegawai->foto)
            <img src="{{ asset('storage/'.$pegawai->foto) }}" class="mx-auto h-28 w-28 rounded-full object-cover" alt="">
        @else
            <span class="mx-auto flex h-28 w-28 items-center justify-center rounded-full bg-[#1e3a5f] text-3xl font-bold text-white">
                {{ collect(explode(' ', $pegawai->nama_lengkap))->take(2)->map(fn ($k) => mb_substr($k,0,1))->implode('') }}</span>
        @endif
        <h1 class="mt-3 text-lg font-bold text-[#1e3a5f]">{{ $pegawai->nama_dengan_gelar }}</h1>
        <p class="font-mono text-xs text-slate-500">NIP {{ $pegawai->nip }}</p>
        <p class="mt-2 text-sm">{{ $pegawai->jabatan?->nama_jabatan }}</p>
        <p class="text-sm text-slate-500">{{ $pegawai->unitKerja?->nama_unit }}</p>
        <div class="mt-3">@include('partials.badge', ['status' => $pegawai->status_aktif])</div>
        <dl class="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-left text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Masa Kerja</dt><dd class="font-medium">{{ $pegawai->masaKerja() }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Golongan</dt><dd class="font-medium">{{ $pegawai->golongan ?? '-' }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Tanggal Pensiun</dt><dd class="font-medium">{{ $f::tanggal($pegawai->tanggal_pensiun) }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Sisa Cuti Tahunan</dt><dd class="font-medium">{{ $sisaCuti }} hari</dd></div>
        </dl>
        <div class="tanpa-cetak mt-4 flex justify-center gap-2">
            @can('update', $pegawai)<a href="{{ route('pegawai.edit', $pegawai) }}" class="btn-utama">Ubah</a>@endcan
            <button onclick="window.print()" class="btn-netral">Cetak</button>
            <a href="{{ route('pegawai.index') }}" class="btn-netral">Kembali</a>
        </div>
    </div>

    {{-- Tab --}}
    <div class="kartu p-5 lg:col-span-2" x-data="{ tab: 'biodata' }">
        <div class="tanpa-cetak mb-4 flex flex-wrap gap-1 border-b border-slate-200 pb-2 text-sm">
            @foreach (['biodata' => 'Biodata', 'kepegawaian' => 'Kepegawaian', 'pendidikan' => 'Pendidikan',
                       'dokumen' => 'Dokumen', 'mutasi' => 'Riwayat Mutasi', 'cuti' => 'Riwayat Cuti'] as $kunci => $label)
                <button @click="tab = '{{ $kunci }}'"
                    :class="tab === '{{ $kunci }}' ? 'bg-[#1e3a5f] text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-md px-3 py-1.5 font-medium">{{ $label }}</button>
            @endforeach
        </div>

        <div x-show="tab === 'biodata'">
            <dl class="grid grid-cols-1 gap-x-6 gap-y-2.5 text-sm sm:grid-cols-2">
                @foreach ([
                    'NIK' => $pegawai->tersamar($pegawai->nik), 'Tempat, Tanggal Lahir' => $pegawai->tempat_lahir.', '.$f::tanggal($pegawai->tanggal_lahir),
                    'Umur' => $pegawai->umur().' tahun', 'Jenis Kelamin' => $pegawai->jenis_kelamin,
                    'Agama' => $pegawai->agama, 'Status Pernikahan' => $pegawai->status_pernikahan,
                    'Alamat' => $pegawai->alamat, 'Email' => $pegawai->email, 'Nomor HP' => $pegawai->no_hp,
                    'NPWP' => $pegawai->tersamar($pegawai->npwp),
                    'Rekening' => trim(($pegawai->nama_bank ?? '').' '.($pegawai->tersamar($pegawai->nomor_rekening) ?? '')),
                ] as $label => $nilai)
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                    <dd class="mt-0.5">{{ $nilai ?: '-' }}</dd></div>
                @endforeach
            </dl>
        </div>

        <div x-show="tab === 'kepegawaian'" x-cloak>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-2.5 text-sm sm:grid-cols-2">
                @foreach ([
                    'Unit Kerja' => $pegawai->unitKerja?->nama_unit, 'Jabatan' => $pegawai->jabatan?->nama_jabatan,
                    'Jenis Jabatan' => $pegawai->jabatan?->jenis_jabatan, 'Eselon' => $pegawai->jabatan?->eselon,
                    'Status Kepegawaian' => $pegawai->status_kepegawaian, 'Golongan / Pangkat' => trim(($pegawai->golongan ?? '-').' / '.($pegawai->pangkat ?? '-')),
                    'TMT CPNS' => $f::tanggal($pegawai->tmt_cpns), 'TMT PNS' => $f::tanggal($pegawai->tmt_pns),
                    'TMT Golongan' => $f::tanggal($pegawai->tmt_golongan), 'Masa Kerja' => $pegawai->masaKerja(),
                    'Tanggal Pensiun' => $f::tanggal($pegawai->tanggal_pensiun), 'Status Aktif' => $pegawai->status_aktif,
                ] as $label => $nilai)
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                    <dd class="mt-0.5">{{ $nilai ?: '-' }}</dd></div>
                @endforeach
            </dl>
        </div>

        <div x-show="tab === 'pendidikan'" x-cloak>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-2.5 text-sm sm:grid-cols-2">
                @foreach (['Pendidikan Terakhir' => $pegawai->pendidikan_terakhir, 'Jurusan' => $pegawai->jurusan,
                    'Nama Institusi' => $pegawai->nama_institusi, 'Tahun Lulus' => $pegawai->tahun_lulus] as $label => $nilai)
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                    <dd class="mt-0.5">{{ $nilai ?: '-' }}</dd></div>
                @endforeach
            </dl>
        </div>

        <div x-show="tab === 'dokumen'" x-cloak>
            <div class="overflow-x-auto">
            <table class="tabel-padat w-full">
                <thead><tr><th>Jenis</th><th>Nomor</th><th>Terbit</th><th>Kedaluwarsa</th><th>Verifikasi</th><th class="tanpa-cetak">Aksi</th></tr></thead>
                <tbody>
                @forelse ($pegawai->dokumen as $d)
                    <tr>
                        <td class="font-medium">{{ $d->jenis_dokumen }}</td>
                        <td>{{ $d->nomor_dokumen ?? '-' }}</td>
                        <td>{{ $f::tanggal($d->tanggal_terbit) }}</td>
                        <td>{{ $f::tanggal($d->tanggal_kedaluwarsa) }}
                            @if ($d->sudahKedaluwarsa())<span class="badge bg-red-600 text-white">Kedaluwarsa</span>
                            @elseif ($d->kedaluwarsaDalamHari(90))<span class="badge bg-red-100 text-red-800">&lt; 90 hari</span>@endif</td>
                        <td>@if ($d->sudah_diverifikasi)<span class="badge bg-emerald-100 text-emerald-800">Terverifikasi</span>
                            <span class="block text-xs text-slate-400">{{ $d->diverifikasi_oleh }}</span>
                            @else<span class="badge bg-amber-100 text-amber-800">Belum</span>@endif</td>
                        <td class="tanpa-cetak whitespace-nowrap">
                            @if ($d->file_dokumen)<a href="{{ asset('storage/'.$d->file_dokumen) }}" target="_blank" class="font-medium text-teal-700 hover:underline">Pratinjau</a>@endif
                            @can('update', $d)
                                @unless ($d->sudah_diverifikasi)
                                    <form method="POST" action="{{ route('dokumen.verifikasi', $d) }}" class="ml-2 inline">@csrf
                                        <button class="font-medium text-[#1e3a5f] hover:underline">Verifikasi</button></form>
                                @endunless
                            @endcan
                            @can('delete', $d)<span class="ml-2">@include('partials.konfirmasi-hapus', ['aksi' => route('dokumen.destroy', $d), 'nama' => $d->jenis_dokumen])</span>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">@include('partials.kosong', ['judul' => 'Belum ada dokumen'])</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            @can('create', App\Models\DokumenPegawai::class)
            <form method="POST" action="{{ route('dokumen.store', $pegawai) }}" enctype="multipart/form-data"
                  class="tanpa-cetak mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 md:grid-cols-3">
                @csrf
                <div><label class="label">Jenis Dokumen *</label>
                    <select name="jenis_dokumen" required class="input">
                        @foreach (['Ijazah','Transkrip Nilai','SK CPNS','SK PNS','SK Kenaikan Pangkat','SK Jabatan','Sertifikat Diklat','KTP','Kartu Keluarga','NPWP','Karpeg','SKP','Lainnya'] as $o)<option>{{ $o }}</option>@endforeach
                    </select></div>
                <div><label class="label">Nomor Dokumen</label><input name="nomor_dokumen" class="input"></div>
                <div><label class="label">Berkas (PDF/JPG/PNG, maks 5 MB)</label><input type="file" name="file_dokumen" accept=".pdf,.jpg,.jpeg,.png" class="input"></div>
                <div><label class="label">Tanggal Terbit</label><input type="date" name="tanggal_terbit" class="input"></div>
                <div><label class="label">Tanggal Kedaluwarsa</label><input type="date" name="tanggal_kedaluwarsa" class="input"></div>
                <div class="flex items-end"><button class="btn-aksen">Unggah Dokumen</button></div>
            </form>
            @endcan
        </div>

        <div x-show="tab === 'mutasi'" x-cloak>
            <ol class="relative space-y-4 border-l-2 border-teal-100 pl-5">
            @forelse ($pegawai->riwayatMutasi as $m)
                <li class="relative">
                    <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full bg-teal-600"></span>
                    <p class="text-sm font-semibold">{{ $m->jenis_mutasi }} @include('partials.badge', ['status' => $m->status_pengajuan])</p>
                    <p class="text-xs text-slate-500">TMT {{ $f::tanggal($m->tmt) }} · {{ $m->unitAsal?->nama_unit ?? '-' }} → {{ $m->unitTujuan?->nama_unit ?? '-' }}
                        @if ($m->golongan_tujuan)· Golongan {{ $m->golongan_asal }} → {{ $m->golongan_tujuan }}@endif</p>
                    <p class="text-sm text-slate-600">{{ $m->alasan }}</p>
                </li>
            @empty
                <li>@include('partials.kosong', ['judul' => 'Belum ada riwayat mutasi'])</li>
            @endforelse
            </ol>
        </div>

        <div x-show="tab === 'cuti'" x-cloak>
            <p class="mb-3 text-sm">Sisa kuota Cuti Tahunan tahun {{ date('Y') }}: <strong>{{ $sisaCuti }} hari kerja</strong> dari 12.</p>
            <table class="tabel-padat w-full">
                <thead><tr><th>Jenis</th><th>Tanggal</th><th>Hari Kerja</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($pegawai->pengajuanCuti as $c)
                    <tr><td>{{ $c->jenis_cuti }}</td>
                        <td>{{ $f::tanggal($c->tanggal_mulai) }} – {{ $f::tanggal($c->tanggal_selesai) }}</td>
                        <td>{{ $c->jumlah_hari_kerja }}</td>
                        <td>@include('partials.badge', ['status' => $c->status_pengajuan])</td></tr>
                @empty
                    <tr><td colspan="4">@include('partials.kosong', ['judul' => 'Belum ada riwayat cuti'])</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
