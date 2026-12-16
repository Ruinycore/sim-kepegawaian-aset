@extends('layouts.app')

@section('title', $aset->kode_aset)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">{{ $aset->nama }}
            <span class="text-base font-medium text-slate-400">{{ $aset->kode_aset }}</span></h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('aset.label', $aset) }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">Label QR</a>
            @can('update', $aset)
                <a href="{{ route('aset.edit', $aset) }}"
                   class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Ubah</a>
            @endcan
            @can('delete', $aset)
                <form method="POST" action="{{ route('aset.destroy', $aset) }}"
                      onsubmit="return confirm('Hapus aset ini?')">
                    @csrf @method('DELETE')
                    <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Hapus</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="mb-3 font-bold text-slate-900">Detail Aset</h2>
            <dl class="space-y-2.5 text-sm">
                @foreach ([
                    'Kategori' => $aset->kategori,
                    'Merek' => $aset->merek ?? '-',
                    'Nomor seri' => $aset->nomor_seri ?? '-',
                    'Lokasi' => $aset->lokasi ?? '-',
                    'Kondisi' => str_replace('_', ' ', $aset->kondisi),
                    'Status' => ucfirst($aset->status),
                    'Penanggung jawab' => $aset->penanggungJawab?->nama ?? '-',
                    'Tanggal perolehan' => $aset->tanggal_perolehan->translatedFormat('d F Y'),
                    'Keterangan' => $aset->keterangan ?? '-',
                ] as $label => $nilai)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">{{ $label }}</dt>
                        <dd class="text-right font-medium">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="mb-3 font-bold text-slate-900">Penyusutan (Garis Lurus)</h2>
            <dl class="space-y-2.5 text-sm">
                @foreach ([
                    'Harga perolehan' => 'Rp '.number_format((float) $aset->harga_perolehan, 0, ',', '.'),
                    'Nilai residu' => 'Rp '.number_format((float) $aset->nilai_residu, 0, ',', '.'),
                    'Masa manfaat' => $aset->masa_manfaat_tahun.' tahun',
                    'Penyusutan / bulan' => 'Rp '.number_format((float) $aset->penyusutanPerBulan(), 0, ',', '.'),
                    'Umur aset' => $aset->umurBulan().' bulan',
                    'Akumulasi penyusutan' => 'Rp '.number_format((float) $aset->akumulasiPenyusutan(), 0, ',', '.'),
                    'Nilai buku' => 'Rp '.number_format((float) $aset->nilaiBuku(), 0, ',', '.'),
                ] as $label => $nilai)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">{{ $label }}</dt>
                        <dd class="text-right font-medium">{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-4">
                <div class="mb-1 flex justify-between text-xs text-slate-400">
                    <span>Masa manfaat terpakai</span><span>{{ $aset->persenMasaManfaatTerpakai() }}%</span>
                </div>
                <div class="h-2.5 rounded-full bg-slate-100">
                    <div class="h-2.5 rounded-full bg-slate-900"
                         style="width: {{ $aset->persenMasaManfaatTerpakai() }}%"></div>
                </div>
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="mb-3 font-bold text-slate-900">Riwayat Peminjaman</h2>
            @forelse ($aset->peminjaman as $pinjam)
                <div class="border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <p class="font-medium">{{ $pinjam->pegawai->nama }}</p>
                    <p class="text-slate-400">
                        {{ $pinjam->tanggal_pinjam->translatedFormat('d M Y') }} →
                        {{ $pinjam->tanggal_kembali?->translatedFormat('d M Y') ?? 'belum kembali' }}
                        {{ $pinjam->terlambat ? '· terlambat' : '' }}</p>
                </div>
            @empty
                <p class="py-2 text-sm text-slate-400">Belum pernah dipinjam.</p>
            @endforelse
        </div>
    </div>
@endsection
