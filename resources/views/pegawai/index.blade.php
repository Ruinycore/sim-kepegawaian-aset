@extends('layouts.app')
@section('judul', 'Data Pegawai')
@section('konten')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-xl font-bold text-[#1e3a5f]">Data Pegawai</h1>
    <div class="flex flex-wrap gap-2 tanpa-cetak">
        @can('create', App\Models\Pegawai::class)
            <a href="{{ route('pegawai.create') }}" class="btn-utama">+ Tambah Pegawai</a>
            <a href="{{ route('pegawai.template-impor') }}" class="btn-netral">Unduh Template Impor</a>
            <form method="POST" action="{{ route('pegawai.impor-pratinjau') }}" enctype="multipart/form-data" class="flex gap-2">
                @csrf
                <input type="file" name="berkas" accept=".xlsx,.xls,.csv" required class="input w-52">
                <button class="btn-aksen">Impor dari Excel</button>
            </form>
        @endcan
        @can('ekspor-data')
            <a href="{{ route('pegawai.export-excel', request()->query()) }}" class="btn-aksen">Ekspor ke Excel</a>
        @endcan
    </div>
</div>

<form method="GET" class="kartu tanpa-cetak mb-4 grid grid-cols-2 gap-3 p-4 md:grid-cols-4 xl:grid-cols-8">
    <div class="col-span-2">
        <label class="label">Pencarian nama / NIP</label>
        <input name="cari" value="{{ request('cari') }}" class="input" placeholder="Ketik nama atau NIP…">
    </div>
    <div><label class="label">Unit Kerja</label>
        <select name="unit_kerja_id" class="input"><option value="">Semua</option>
            @foreach ($unitKerja as $u)<option value="{{ $u->id }}" @selected(request('unit_kerja_id') == $u->id)>{{ $u->nama_unit }}</option>@endforeach
        </select></div>
    <div><label class="label">Jabatan</label>
        <select name="jabatan_id" class="input"><option value="">Semua</option>
            @foreach ($jabatan as $j)<option value="{{ $j->id }}" @selected(request('jabatan_id') == $j->id)>{{ $j->nama_jabatan }}</option>@endforeach
        </select></div>
    <div><label class="label">Golongan</label>
        <select name="golongan" class="input"><option value="">Semua</option>
            @foreach (['I/a','I/b','I/c','I/d','II/a','II/b','II/c','II/d','III/a','III/b','III/c','III/d','IV/a','IV/b','IV/c','IV/d','IV/e'] as $g)
                <option @selected(request('golongan') === $g)>{{ $g }}</option>@endforeach
        </select></div>
    <div><label class="label">Status Kepegawaian</label>
        <select name="status_kepegawaian" class="input"><option value="">Semua</option>
            @foreach (['PNS','PPPK','Honorer','Kontrak'] as $s)<option @selected(request('status_kepegawaian') === $s)>{{ $s }}</option>@endforeach
        </select></div>
    <div><label class="label">Status Aktif</label>
        <select name="status_aktif" class="input"><option value="">Semua</option>
            @foreach (['Aktif','Cuti','Tugas Belajar','Pensiun','Mutasi Keluar','Nonaktif'] as $s)<option @selected(request('status_aktif') === $s)>{{ $s }}</option>@endforeach
        </select></div>
    <div><label class="label">Jenis Kelamin</label>
        <select name="jenis_kelamin" class="input"><option value="">Semua</option>
            @foreach (['Laki-laki','Perempuan'] as $s)<option @selected(request('jenis_kelamin') === $s)>{{ $s }}</option>@endforeach
        </select></div>
    <div><label class="label">Pendidikan</label>
        <select name="pendidikan_terakhir" class="input"><option value="">Semua</option>
            @foreach (['SD','SMP','SMA/SMK','D1','D2','D3','D4','S1','S2','S3'] as $s)<option @selected(request('pendidikan_terakhir') === $s)>{{ $s }}</option>@endforeach
        </select></div>
    <div class="col-span-2 flex items-end gap-2 md:col-span-4 xl:col-span-8">
        <button class="btn-utama">Terapkan Filter</button>
        <a href="{{ route('pegawai.index') }}" class="btn-netral">Atur Ulang</a>
        <span class="ml-auto text-xs text-slate-500">Baris berlatar kuning muda: pensiun dalam 12 bulan.</span>
    </div>
</form>

<div class="kartu overflow-x-auto">
    <table class="tabel-padat w-full">
        <thead><tr>
            <th>Foto</th>
            @foreach (['nip' => 'NIP', 'nama_lengkap' => 'Nama Lengkap', 'golongan' => 'Golongan', 'status_aktif' => 'Status'] as $kolom => $label)
                <th><a class="hover:text-teal-700" href="{{ route('pegawai.index', array_merge(request()->query(), ['urut' => $kolom, 'arah' => request('urut') === $kolom && request('arah') !== 'desc' ? 'desc' : 'asc'])) }}">
                    {{ $label }} {{ request('urut') === $kolom ? (request('arah') === 'desc' ? '↓' : '↑') : '' }}</a></th>
                @if ($kolom === 'nama_lengkap')<th>Jabatan</th><th>Unit Kerja</th>@endif
            @endforeach
            <th class="tanpa-cetak">Aksi</th>
        </tr></thead>
        <tbody>
        @forelse ($pegawai as $p)
            <tr class="{{ $p->pensiunDalamBulan(12) ? 'bg-yellow-50' : '' }} cursor-pointer" onclick="window.location='{{ route('pegawai.show', $p) }}'">
                <td>
                    @if ($p->foto)<img src="{{ asset('storage/'.$p->foto) }}" class="h-8 w-8 rounded-full object-cover" alt="">
                    @else<span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#1e3a5f] text-[11px] font-bold text-white">{{ collect(explode(' ', $p->nama_lengkap))->take(2)->map(fn ($k) => mb_substr($k,0,1))->implode('') }}</span>@endif
                </td>
                <td class="font-mono text-xs">{{ $p->nip }}</td>
                <td class="font-medium text-slate-800">{{ $p->nama_dengan_gelar }}</td>
                <td>{{ $p->jabatan?->nama_jabatan }}</td>
                <td>{{ $p->unitKerja?->nama_unit }}</td>
                <td>{{ $p->golongan ?? '-' }}</td>
                <td>@include('partials.badge', ['status' => $p->status_aktif])</td>
                <td class="tanpa-cetak whitespace-nowrap" onclick="event.stopPropagation()">
                    <a href="{{ route('pegawai.show', $p) }}" class="font-medium text-teal-700 hover:underline">Detail</a>
                    @can('update', $p)<a href="{{ route('pegawai.edit', $p) }}" class="ml-2 font-medium text-[#1e3a5f] hover:underline">Ubah</a>@endcan
                    @can('delete', $p)<span class="ml-2">@include('partials.konfirmasi-hapus', ['aksi' => route('pegawai.destroy', $p), 'nama' => $p->nama_lengkap])</span>@endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8">@include('partials.kosong', ['judul' => 'Tidak ada pegawai yang sesuai'])</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $pegawai->links() }}</div>
@endsection
