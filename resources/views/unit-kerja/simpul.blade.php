{{-- Simpul pohon unit kerja (rekursif) --}}
<li x-data="{ buka: true }">
    <div class="flex flex-wrap items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-2">
        @if ($unit->children->isNotEmpty())
            <button @click="buka = !buka" class="rounded border border-slate-300 px-1.5 text-xs" x-text="buka ? '−' : '+'"></button>
        @else<span class="w-6"></span>@endif
        <span class="font-semibold text-[#1e3a5f]">{{ $unit->nama_unit }}</span>
        <span class="badge bg-slate-100 text-slate-700">{{ $unit->tipe_unit }}</span>
        <span class="text-xs text-slate-500">{{ $unit->kode_unit }} · {{ $jumlahPerUnit[$unit->id] ?? 0 }} pegawai
            · Kepala: {{ $unit->kepalaUnit?->nama_lengkap ?? '—' }} · {{ $unit->lokasi }}</span>
        @can('create', App\Models\UnitKerja::class)
            <button class="tanpa-cetak ml-auto text-xs font-medium text-teal-700 hover:underline"
                    @click="$dispatch('tambah-sub', { induk: {{ $unit->id }}, nama: '{{ addslashes($unit->nama_unit) }}' })">+ Sub-unit</button>
        @endcan
        @can('delete', $unit)
            <span class="tanpa-cetak">@include('partials.konfirmasi-hapus', ['aksi' => route('unit-kerja.destroy', $unit), 'nama' => $unit->nama_unit])</span>
        @endcan
    </div>
    @if ($unit->children->isNotEmpty())
        <ul x-show="buka" class="ml-6 mt-2 space-y-2 border-l-2 border-teal-100 pl-4">
            @foreach ($unit->children as $anak)
                @include('unit-kerja.simpul', ['unit' => $anak])
            @endforeach
        </ul>
    @endif
</li>
