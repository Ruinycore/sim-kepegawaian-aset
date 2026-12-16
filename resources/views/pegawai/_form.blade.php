@if ($errors->any())
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2">
    @foreach ([
        ['nip', 'NIP', 'text'], ['nama', 'Nama lengkap', 'text'],
        ['email', 'Email', 'email'], ['telepon', 'Telepon', 'text'],
        ['jabatan', 'Jabatan', 'text'], ['departemen', 'Departemen', 'text'],
        ['tanggal_lahir', 'Tanggal lahir', 'date'], ['tanggal_masuk', 'Tanggal masuk', 'date'],
    ] as [$field, $label, $type])
        <div>
            <label for="{{ $field }}" class="mb-1 block text-sm font-semibold">{{ $label }}</label>
            <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}"
                   value="{{ old($field, isset($pegawai) ? (in_array($field, ['tanggal_lahir', 'tanggal_masuk']) ? $pegawai->$field->format('Y-m-d') : $pegawai->$field) : '') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-slate-900 focus:outline-none">
        </div>
    @endforeach
    <div>
        <label for="status" class="mb-1 block text-sm font-semibold">Status</label>
        <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            @foreach (['aktif', 'cuti', 'nonaktif'] as $status)
                <option value="{{ $status }}" @selected(old('status', $pegawai->status ?? 'aktif') === $status)>
                    {{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="foto" class="mb-1 block text-sm font-semibold">Foto (maks 2 MB, otomatis diperkecil)</label>
        <input type="file" id="foto" name="foto" accept="image/*"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
</div>

<div class="mt-6 flex gap-2">
    <button class="rounded-lg bg-slate-900 px-5 py-2.5 font-semibold text-white hover:bg-slate-700">Simpan</button>
    <a href="{{ route('pegawai.index') }}" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 font-semibold">Batal</a>
</div>
