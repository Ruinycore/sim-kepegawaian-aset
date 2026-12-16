@extends('layouts.app')

@section('title', $pegawai->nama)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">{{ $pegawai->nama }}</h1>
        <div class="flex gap-2">
            @can('update', $pegawai)
                <a href="{{ route('pegawai.edit', $pegawai) }}"
                   class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Ubah</a>
            @endcan
            @can('delete', $pegawai)
                <form method="POST" action="{{ route('pegawai.destroy', $pegawai) }}"
                      onsubmit="return confirm('Hapus data pegawai ini?')">
                    @csrf @method('DELETE')
                    <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Hapus</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            @if ($pegawai->foto)
                <img src="{{ asset('storage/'.$pegawai->foto) }}" alt="Foto {{ $pegawai->nama }}"
                     class="mb-4 h-32 w-32 rounded-2xl object-cover">
            @endif
            <dl class="space-y-2.5 text-sm">
                @foreach ([
                    'NIP' => $pegawai->nip,
                    'Jabatan' => $pegawai->jabatan,
                    'Departemen' => $pegawai->departemen,
                    'Email' => $pegawai->email,
                    'Telepon' => $pegawai->telepon ?? '-',
                    'Status' => ucfirst($pegawai->status),
                    'Tanggal lahir' => $pegawai->tanggal_lahir->translatedFormat('d F Y').' ('.$pegawai->umur().' tahun)',
                    'Tanggal masuk' => $pegawai->tanggal_masuk->translatedFormat('d F Y'),
                    'Masa kerja' => $pegawai->masaKerja(),
                    'Pensiun' => $pegawai->tanggalPensiun()->translatedFormat('d F Y').' ('.$pegawai->sisaMasaKerja().')',
                ] as $label => $nilai)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">{{ $label }}</dt>
                        <dd class="text-right font-medium">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="font-bold text-slate-900">Aset yang Dipegang</h2>
                @forelse ($pegawai->asetDipegang as $aset)
                    <div class="flex justify-between border-b border-slate-100 py-2.5 text-sm last:border-0">
                        <a href="{{ route('aset.show', $aset) }}" class="font-medium hover:underline">
                            {{ $aset->kode_aset }} — {{ $aset->nama }}</a>
                        <span class="text-slate-400">{{ str_replace('_', ' ', $aset->kondisi) }}</span>
                    </div>
                @empty
                    <p class="py-2 text-sm text-slate-400">Tidak memegang aset.</p>
                @endforelse
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="font-bold text-slate-900">Riwayat Peminjaman</h2>
                @forelse ($pegawai->peminjaman as $pinjam)
                    <div class="flex justify-between border-b border-slate-100 py-2.5 text-sm last:border-0">
                        <span>{{ $pinjam->aset->kode_aset }} — {{ $pinjam->aset->nama }}</span>
                        <span class="text-slate-400">
                            {{ $pinjam->tanggal_pinjam->translatedFormat('d M Y') }} ·
                            {{ $pinjam->status === 'dipinjam' ? ($pinjam->terlambat ? 'terlambat' : 'dipinjam') : 'dikembalikan' }}
                        </span>
                    </div>
                @empty
                    <p class="py-2 text-sm text-slate-400">Belum pernah meminjam aset.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
