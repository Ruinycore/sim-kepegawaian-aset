<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(): View
    {
        Gate::authorize('kelola-pengguna');

        return view('pengguna.index', [
            'pengguna' => User::with(['unitKerja:id,nama_unit', 'pegawai:id,nama_lengkap'])->orderBy('name')->paginate(25),
            'peran' => Role::cases(),
            'unitKerja' => UnitKerja::orderBy('nama_unit')->get(['id', 'nama_unit']),
            'pegawai' => Pegawai::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-pengguna');
        $data = $this->validasi($request, true);
        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return back()->with('sukses', 'Akun pengguna berhasil dibuat.');
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        Gate::authorize('kelola-pengguna');
        $data = $this->validasi($request, false, $pengguna);
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $pengguna->update($data);

        return back()->with('sukses', 'Akun '.$pengguna->name.' berhasil diperbarui.');
    }

    private function validasi(Request $request, bool $baru, ?User $u = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($u)],
            'password' => [$baru ? 'required' : 'nullable', Password::min(8)],
            'peran_aplikasi' => ['required', Rule::enum(Role::class)],
            'unit_kerja_id' => ['nullable', 'exists:unit_kerjas,id'],
            'pegawai_id' => ['nullable', 'exists:pegawais,id', Rule::unique('users', 'pegawai_id')->ignore($u)],
            'akun_aktif' => ['boolean'],
        ]);
    }
}
