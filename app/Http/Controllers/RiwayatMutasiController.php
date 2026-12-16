<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Jabatan;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\RiwayatMutasi;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RiwayatMutasiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RiwayatMutasi::class);
        $q = RiwayatMutasi::terlihatOleh($request->user())
            ->with(['pegawai:id,nama_lengkap,unit_kerja_id', 'unitAsal:id,nama_unit', 'unitTujuan:id,nama_unit',
                'jabatanAsal:id,nama_jabatan', 'jabatanTujuan:id,nama_jabatan'])
            ->when($request->filled('status'), fn ($w) => $w->where('status_pengajuan', $request->input('status')))
            ->latest();

        return view('mutasi.index', ['mutasi' => $q->paginate(25)->withQueryString(),
            'pegawai' => Pegawai::terlihatOleh($request->user())->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'unit_kerja_id', 'jabatan_id', 'golongan']),
            'unitKerja' => UnitKerja::orderBy('nama_unit')->get(['id', 'nama_unit']),
            'jabatan' => Jabatan::orderBy('nama_jabatan')->get(['id', 'nama_jabatan'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', RiwayatMutasi::class);
        $data = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawais,id'],
            'jenis_mutasi' => ['required', Rule::in(['Mutasi Unit Kerja', 'Promosi Jabatan', 'Demosi', 'Rotasi', 'Kenaikan Pangkat', 'Kenaikan Gaji Berkala', 'Pensiun'])],
            'unit_tujuan_id' => ['nullable', 'exists:unit_kerjas,id'],
            'jabatan_tujuan_id' => ['nullable', 'exists:jabatans,id'],
            'golongan_tujuan' => ['nullable', 'string', 'max:10'],
            'tmt' => ['required', 'date'], 'nomor_sk' => ['nullable', 'string'], 'tanggal_sk' => ['nullable', 'date'],
            'file_sk' => $this->aturanBerkas(), 'alasan' => ['required', 'string'],
            'aksi' => ['required', Rule::in(['draft', 'ajukan'])],
        ]);
        if ($request->user()->isPegawai()) {
            $data['pegawai_id'] = $request->user()->pegawai_id;
        }
        $pegawai = Pegawai::findOrFail($data['pegawai_id']);
        if ($request->hasFile('file_sk')) {
            $data['file_sk'] = $this->simpanBerkas($request->file('file_sk'), 'sk-mutasi');
        }
        unset($data['aksi']);
        $mutasi = RiwayatMutasi::create($data + [
            'unit_asal_id' => $pegawai->unit_kerja_id, 'jabatan_asal_id' => $pegawai->jabatan_id,
            'golongan_asal' => $pegawai->golongan,
            'status_pengajuan' => $request->input('aksi') === 'ajukan' ? 'Diajukan' : 'Draft',
            'diajukan_oleh' => $request->user()->name,
            'tanggal_pengajuan' => $request->input('aksi') === 'ajukan' ? today() : null,
        ]);
        if ($mutasi->status_pengajuan === 'Diajukan') {
            Notifikasi::kePeran('Pimpinan Unit', 'Pengajuan mutasi baru',
                $pegawai->nama_lengkap.' mengajukan '.$mutasi->jenis_mutasi, route('persetujuan.index'));
        }

        return back()->with('sukses', 'Pengajuan mutasi berhasil disimpan dengan status '.$mutasi->status_pengajuan.'.');
    }

    public function ajukan(RiwayatMutasi $mutasi): RedirectResponse
    {
        $this->authorize('update', $mutasi);
        abort_unless($mutasi->status_pengajuan === 'Draft', 422);
        $mutasi->update(['status_pengajuan' => 'Diajukan', 'tanggal_pengajuan' => today()]);
        Notifikasi::kePeran('Pimpinan Unit', 'Pengajuan mutasi baru',
            $mutasi->pegawai->nama_lengkap.' mengajukan '.$mutasi->jenis_mutasi, route('persetujuan.index'));

        return back()->with('sukses', 'Pengajuan mutasi telah diajukan.');
    }

    /** Persetujuan berjenjang: Pimpinan Unit lalu Admin Kepegawaian. */
    public function setujui(Request $request, RiwayatMutasi $mutasi): RedirectResponse
    {
        $u = $request->user();
        if ($mutasi->status_pengajuan === 'Diajukan') {
            abort_unless($u->isSuperadmin() || ($u->isPimpinanUnit() && $u->bisaLihatUnit($mutasi->pegawai->unit_kerja_id)), 403,
                'Hanya Pimpinan Unit pegawai yang bersangkutan yang dapat menyetujui tahap ini.');
            $mutasi->update(['status_pengajuan' => 'Disetujui Pimpinan Unit',
                'disetujui_pimpinan_oleh' => $u->name, 'tanggal_persetujuan_pimpinan' => today()]);
            Notifikasi::kePeran('Admin Kepegawaian', 'Mutasi menunggu persetujuan akhir',
                'Mutasi '.$mutasi->pegawai->nama_lengkap.' telah disetujui pimpinan unit.', route('persetujuan.index'));
        } elseif ($mutasi->status_pengajuan === 'Disetujui Pimpinan Unit') {
            abort_unless($u->can('setujui-kepegawaian'), 403, 'Persetujuan akhir oleh Admin Kepegawaian.');
            $mutasi->update(['status_pengajuan' => 'Disetujui Kepegawaian',
                'disetujui_kepegawaian_oleh' => $u->name, 'tanggal_persetujuan_kepegawaian' => today()]);
            // Terapkan ke data pegawai terhitung sejak TMT.
            $pegawai = $mutasi->pegawai;
            $pegawai->fill(array_filter([
                'unit_kerja_id' => $mutasi->unit_tujuan_id,
                'jabatan_id' => $mutasi->jabatan_tujuan_id,
                'golongan' => $mutasi->golongan_tujuan,
            ]));
            if ($mutasi->jenis_mutasi === 'Pensiun') {
                $pegawai->status_aktif = 'Pensiun';
            }
            $pegawai->save();
        } else {
            abort(422, 'Pengajuan tidak dalam tahap persetujuan.');
        }
        AuditLog::catat('Setujui', 'RiwayatMutasi', $mutasi->id, $mutasi->pegawai->nama_lengkap);
        Notifikasi::kePegawai($mutasi->pegawai_id, 'Status mutasi berubah',
            'Pengajuan '.$mutasi->jenis_mutasi.' kini berstatus '.$mutasi->status_pengajuan.'.', route('mutasi.index'));

        return back()->with('sukses', 'Pengajuan mutasi disetujui: '.$mutasi->status_pengajuan.'.');
    }

    public function tolak(Request $request, RiwayatMutasi $mutasi): RedirectResponse
    {
        $u = $request->user();
        abort_unless($u->isSuperadmin() || $u->isAdminKepegawaian()
            || ($u->isPimpinanUnit() && $u->bisaLihatUnit($mutasi->pegawai->unit_kerja_id)), 403);
        $data = $request->validate(['catatan_penolakan' => ['required', 'string']],
            ['catatan_penolakan.required' => 'Alasan penolakan wajib diisi.']);
        $mutasi->update(['status_pengajuan' => 'Ditolak'] + $data);
        AuditLog::catat('Tolak', 'RiwayatMutasi', $mutasi->id, $mutasi->pegawai->nama_lengkap, null, $data);
        Notifikasi::kePegawai($mutasi->pegawai_id, 'Mutasi ditolak',
            'Pengajuan '.$mutasi->jenis_mutasi.' ditolak: '.$data['catatan_penolakan'], route('mutasi.index'));

        return back()->with('sukses', 'Pengajuan mutasi ditolak.');
    }
}
