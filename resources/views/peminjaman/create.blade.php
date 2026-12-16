@extends('layouts.app')

@section('title', 'Catat Peminjaman')

@section('content')
    <h1 class="text-2xl font-bold text-slate-900">Catat Peminjaman Aset</h1>

    <form method="POST" action="{{ route('peminjaman.store') }}"
          class="mt-6 max-w-2xl rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="aset_id" class="mb-1 block text-sm font-semibold">Aset (yang tersedia)</label>
                <select id="aset_id" name="aset_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">— pilih aset —</option>
                    @foreach ($asets as $aset)
                        <option value="{{ $aset->id }}" @selected((int) old('aset_id') === $aset->id)>
                            {{ $aset->kode_aset }} — {{ $aset->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="pegawai_id" class="mb-1 block text-sm font-semibold">Peminjam</label>
                <select id="pegawai_id" name="pegawai_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">— pilih pegawai —</option>
                    @foreach ($pegawais as $pegawai)
                        <option value="{{ $pegawai->id }}" @selected((int) old('pegawai_id') === $pegawai->id)>
                            {{ $pegawai->nama }} ({{ $pegawai->departemen }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal_pinjam" class="mb-1 block text-sm font-semibold">Tanggal pinjam</label>
                <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" required
                       value="{{ old('tanggal_pinjam', now()->format('Y-m-d')) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label for="tanggal_kembali_rencana" class="mb-1 block text-sm font-semibold">Rencana kembali</label>
                <input type="date" id="tanggal_kembali_rencana" name="tanggal_kembali_rencana"
                       value="{{ old('tanggal_kembali_rencana') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label for="kondisi_saat_pinjam" class="mb-1 block text-sm font-semibold">Kondisi saat dipinjam</label>
                <select id="kondisi_saat_pinjam" name="kondisi_saat_pinjam"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="baik">Baik</option>
                    <option value="rusak_ringan">Rusak ringan</option>
                    <option value="rusak_berat">Rusak berat</option>
                </select>
            </div>
            <div>
                <label for="catatan" class="mb-1 block text-sm font-semibold">Catatan</label>
                <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
        </div>

        <div class="mt-6 flex gap-2">
            <button class="rounded-lg bg-slate-900 px-5 py-2.5 font-semibold text-white hover:bg-slate-700">
                Simpan Peminjaman</button>
            <a href="{{ route('peminjaman.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 font-semibold">Batal</a>
        </div>
    </form>
@endsection
