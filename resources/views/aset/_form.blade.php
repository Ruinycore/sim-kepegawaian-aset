@if ($errors->any())
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2">
    @foreach ([
        ['kode_aset', 'Kode aset', 'text'], ['nama', 'Nama aset', 'text'],
        ['kategori', 'Kategori', 'text'], ['merek', 'Merek', 'text'],
        ['nomor_seri', 'Nomor seri', 'text'], ['lokasi', 'Lokasi', 'text'],
        ['tanggal_perolehan', 'Tanggal perolehan', 'date'],
        ['harga_perolehan', 'Harga perolehan (Rp)', 'number'],
        ['masa_manfaat_tahun', 'Masa manfaat (tahun)', 'number'],
        ['nilai_residu', 'Nilai residu (Rp)', 'number'],
    ] as [$field, $label, $type])
        <div>
            <label for="{{ $field }}" class="mb-1 block text-sm font-semibold">{{ $label }}</label>
            <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}"
                   @if ($type === 'number') step="any" min="0" @endif
                   value="{{ old($field, isset($aset) ? ($field === 'tanggal_perolehan' ? $aset->$field->format('Y-m-d') : $aset->$field) : '') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-slate-900 focus:outline-none">
        </div>
    @endforeach

    <div>
        <label for="kondisi" class="mb-1 block text-sm font-semibold">Kondisi</label>
        <select id="kondisi" name="kondisi" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @foreach (['baik', 'rusak_ringan', 'rusak_berat'] as $kondisi)
                <option value="{{ $kondisi }}" @selected(old('kondisi', $aset->kondisi ?? 'baik') === $kondisi)>
                    {{ ucfirst(str_replace('_', ' ', $kondisi)) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="status" class="mb-1 block text-sm font-semibold">Status</label>
        <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @foreach (['tersedia', 'dipakai', 'maintenance', 'dihapus'] as $status)
                <option value="{{ $status }}" @selected(old('status', $aset->status ?? 'tersedia') === $status)>
                    {{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="pegawai_id" class="mb-1 block text-sm font-semibold">Penanggung jawab</label>
        <select id="pegawai_id" name="pegawai_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <option value="">— tidak ada —</option>
            @foreach ($pegawais as $pegawai)
                <option value="{{ $pegawai->id }}" @selected((int) old('pegawai_id', $aset->pegawai_id ?? 0) === $pegawai->id)>
                    {{ $pegawai->nama }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="keterangan" class="mb-1 block text-sm font-semibold">Keterangan</label>
        <input type="text" id="keterangan" name="keterangan"
               value="{{ old('keterangan', $aset->keterangan ?? '') }}"
               class="w-full rounded-lg border border-slate-300 px-3 py-2">
    </div>
</div>

<div class="mt-6 flex gap-2">
    <button class="rounded-lg bg-slate-900 px-5 py-2.5 font-semibold text-white hover:bg-slate-700">Simpan</button>
    <a href="{{ route('aset.index') }}" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 font-semibold">Batal</a>
</div>
