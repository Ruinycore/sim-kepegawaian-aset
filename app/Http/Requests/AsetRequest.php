<?php

namespace App\Http\Requests;

use App\Models\Aset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $aset = $this->route('aset');

        return $aset
            ? $this->user()->can('update', $aset)
            : $this->user()->can('create', Aset::class);
    }

    public function rules(): array
    {
        $id = $this->route('aset')?->id;

        return [
            'kode_aset' => ['required', 'string', 'max:40', Rule::unique('asets', 'kode_aset')->ignore($id)],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:100'],
            'merek' => ['nullable', 'string', 'max:100'],
            'nomor_seri' => ['nullable', 'string', 'max:100'],
            'tanggal_perolehan' => ['required', 'date', 'before_or_equal:today'],
            'harga_perolehan' => ['required', 'numeric', 'min:0'],
            'masa_manfaat_tahun' => ['required', 'integer', 'min:1', 'max:50'],
            'nilai_residu' => ['nullable', 'numeric', 'min:0', 'lte:harga_perolehan'],
            'kondisi' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
            'status' => ['required', Rule::in(['tersedia', 'dipakai', 'maintenance', 'dihapus'])],
            'lokasi' => ['nullable', 'string', 'max:100'],
            'pegawai_id' => ['nullable', 'exists:pegawais,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
