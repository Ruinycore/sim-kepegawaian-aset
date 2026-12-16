<?php

namespace App\Http\Requests;

use App\Models\Pegawai;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PegawaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pegawai = $this->route('pegawai');

        return $pegawai
            ? $this->user()->can('update', $pegawai)
            : $this->user()->can('create', Pegawai::class);
    }

    public function rules(): array
    {
        $id = $this->route('pegawai')?->id;

        return [
            'nip' => ['required', 'string', 'max:30', Rule::unique('pegawais', 'nip')->ignore($id)],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('pegawais', 'email')->ignore($id)],
            'telepon' => ['nullable', 'string', 'max:30'],
            'jabatan' => ['required', 'string', 'max:100'],
            'departemen' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'tanggal_masuk' => ['required', 'date', 'after:tanggal_lahir'],
            'status' => ['required', Rule::in(['aktif', 'cuti', 'nonaktif'])],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
