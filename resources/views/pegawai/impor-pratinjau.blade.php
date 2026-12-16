@extends('layouts.app')
@section('judul', 'Pratinjau Impor Pegawai')
@section('konten')
<h1 class="mb-1 text-xl font-bold text-[#1e3a5f]">Pratinjau Impor Pegawai</h1>
<p class="mb-4 text-sm text-slate-600">Periksa hasil validasi tiap baris. Hanya baris valid yang dipilih yang akan diimpor.</p>
<form method="POST" action="{{ route('pegawai.impor-simpan') }}">
    @csrf
    <div class="kartu overflow-x-auto">
        <table class="tabel-padat w-full">
            <thead><tr><th>Impor?</th><th>Baris</th><th>NIP</th><th>Nama</th><th>Kode Unit</th><th>Kode Jabatan</th><th>Status Validasi</th></tr></thead>
            <tbody>
            @foreach ($hasil as $r)
                <tr class="{{ $r['valid'] ? '' : 'bg-red-50' }}">
                    <td><input type="checkbox" name="baris[]" value="{{ $r['nomor'] }}" @checked($r['valid']) @disabled(! $r['valid'])></td>
                    <td>{{ $r['nomor'] }}</td>
                    <td class="font-mono text-xs">{{ $r['data']['nip'] ?? '-' }}</td>
                    <td>{{ $r['data']['nama_lengkap'] ?? '-' }}</td>
                    <td>{{ $r['data']['kode_unit'] ?? '-' }}</td>
                    <td>{{ $r['data']['kode_jabatan'] ?? '-' }}</td>
                    <td>@if ($r['valid'])<span class="badge bg-emerald-100 text-emerald-800">Valid</span>
                        @else<span class="text-red-700">{{ implode('; ', $r['masalah']) }}</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4 flex gap-2">
        <button class="btn-aksen">Impor Baris Valid Terpilih</button>
        <a href="{{ route('pegawai.index') }}" class="btn-netral">Batal</a>
    </div>
</form>
@endsection
