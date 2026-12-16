<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PengajuanCutiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PengajuanCuti::class);
        $q = PengajuanCuti::terlihatOleh($request->user())
            ->with('pegawai:id,nama_lengkap,unit_kerja_id')
            ->when($request->filled('status'), fn ($w) => $w->where('status_pengajuan', $request->input('status')))
            ->latest('tanggal_mulai');

        return view('cuti.index', ['cuti' => $q->paginate(25)->withQueryString(),
            'pegawai' => PegajuanCuti::class ? Pegawai::terlihatOleh($request->user())->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']) : []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PengajuanCuti::class);
        $data = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawais,id'],
            'jenis_cuti' => ['required', Rule::in(['Cuti Tahunan', 'Cuti Sakit', 'Cuti Melahirkan', 'Cuti Besar', 'Cuti Alasan Penting', 'Cuti di Luar Tanggungan Negara'])],
            'tanggal_mulai' => ['required', 'date'], 'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string'], 'alamat_selama_cuti' => ['nullable', 'string'],
            'kontak_darurat' => ['nullable', 'string', 'max:50'],
            'file_pendukung' => $this->aturanBerkas(),
            'aksi' => ['required', Rule::in(['draft', 'ajukan'])],
        ]);
        if ($request->user()->isPegawai()) {
            $data['pegawai_id'] = $request->user()->pegawai_id;
        }
        $mulai = Carbon::parse($data['tanggal_mulai']);
        $selesai = Carbon::parse($data['tanggal_selesai']);
        $hariKerja = PengajuanCuti::hitungHariKerja($mulai, $selesai);
        $hariKalender = $mulai->diffInDays($selesai) + 1;

        // Validasi bisnis cuti.
        if (in_array($data['jenis_cuti'], ['Cuti Sakit', 'Cuti Melahirkan'], true) && ! $request->hasFile('file_pendukung')) {
            throw ValidationException::withMessages(['file_pendukung' => 'Berkas pendukung wajib untuk '.$data['jenis_cuti'].'.']);
        }
        if ($data['jenis_cuti'] === 'Cuti Melahirkan' && $hariKalender > 90) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Cuti Melahirkan maksimal 90 hari kalender.']);
        }
        if ($data['jenis_cuti'] === 'Cuti Sakit' && $hariKalender > 14 && ! $request->hasFile('file_pendukung')) {
            throw ValidationException::withMessages(['file_pendukung' => 'Cuti Sakit lebih dari 14 hari wajib melampirkan surat dokter.']);
        }
        $sisa = PengajuanCuti::sisaKuota($data['pegawai_id'], $mulai->year);
        if ($data['jenis_cuti'] === 'Cuti Tahunan' && $hariKerja > $sisa) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Kuota Cuti Tahunan tidak mencukupi. Sisa kuota '.$sisa.' hari kerja, pengajuan '.$hariKerja.' hari kerja.']);
        }
        $tumpang = PengajuanCuti::where('pegawai_id', $data['pegawai_id'])
            ->where('status_pengajuan', 'Disetujui Kepegawaian')
            ->where('tanggal_mulai', '<=', $selesai)->where('tanggal_selesai', '>=', $mulai)->exists();
        if ($tumpang) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Rentang tanggal bertumpuk dengan cuti lain yang sudah disetujui.']);
        }

        if ($request->hasFile('file_pendukung')) {
            $data['file_pendukung'] = $this->simpanBerkas($request->file('file_pendukung'), 'berkas-cuti');
        }
        unset($data['aksi']);
        $cuti = PengajuanCuti::create($data + [
            'jumlah_hari_kerja' => $hariKerja,
            'sisa_cuti_sebelum' => $data['jenis_cuti'] === 'Cuti Tahunan' ? $sisa : null,
            'status_pengajuan' => $request->input('aksi') === 'ajukan' ? 'Diajukan' : 'Draft',
        ]);
        if ($cuti->status_pengajuan === 'Diajukan') {
            Notifikasi::kePeran('Pimpinan Unit', 'Pengajuan cuti baru',
                $cuti->pegawai->nama_lengkap.' mengajukan '.$cuti->jenis_cuti, route('persetujuan.index'));
        }

        return back()->with('sukses', 'Pengajuan cuti berhasil disimpan ('.$hariKerja.' hari kerja), status '.$cuti->status_pengajuan.'.');
    }

    public function ajukan(PengajuanCuti $cuti): RedirectResponse
    {
        $this->authorize('update', $cuti);
        abort_unless($cuti->status_pengajuan === 'Draft', 422);
        $cuti->update(['status_pengajuan' => 'Diajukan']);
        Notifikasi::kePeran('Pimpinan Unit', 'Pengajuan cuti baru',
            $cuti->pegawai->nama_lengkap.' mengajukan '.$cuti->jenis_cuti, route('persetujuan.index'));

        return back()->with('sukses', 'Pengajuan cuti telah diajukan.');
    }

    public function setujui(Request $request, PengajuanCuti $cuti): RedirectResponse
    {
        $u = $request->user();
        if ($cuti->status_pengajuan === 'Diajukan') {
            abort_unless($u->isSuperadmin() || ($u->isPimpinanUnit() && $u->bisaLihatUnit($cuti->pegawai->unit_kerja_id)), 403,
                'Hanya atasan langsung (Pimpinan Unit) yang dapat menyetujui tahap ini.');
            $cuti->update(['status_pengajuan' => 'Disetujui Atasan Langsung',
                'pejabat_penyetuju' => $u->name, 'tanggal_persetujuan' => today()]);
            Notifikasi::kePeran('Admin Kepegawaian', 'Cuti menunggu persetujuan akhir',
                'Cuti '.$cuti->pegawai->nama_lengkap.' telah disetujui atasan langsung.', route('persetujuan.index'));
        } elseif ($cuti->status_pengajuan === 'Disetujui Atasan Langsung') {
            abort_unless($u->can('setujui-kepegawaian'), 403, 'Persetujuan akhir oleh Admin Kepegawaian.');
            $sisa = PengajuanCuti::sisaKuota($cuti->pegawai_id, $cuti->tanggal_mulai->year);
            if ($cuti->jenis_cuti === 'Cuti Tahunan' && $cuti->jumlah_hari_kerja > $sisa) {
                throw ValidationException::withMessages(['cuti' => 'Kuota cuti tahunan tidak mencukupi saat persetujuan akhir.']);
            }
            $cuti->update(['status_pengajuan' => 'Disetujui Kepegawaian',
                'pejabat_penyetuju' => $u->name, 'tanggal_persetujuan' => today(),
                'sisa_cuti_sesudah' => $cuti->jenis_cuti === 'Cuti Tahunan' ? $sisa - $cuti->jumlah_hari_kerja : null]);
        } else {
            abort(422, 'Pengajuan tidak dalam tahap persetujuan.');
        }
        AuditLog::catat('Setujui', 'PengajuanCuti', $cuti->id, $cuti->pegawai->nama_lengkap);
        Notifikasi::kePegawai($cuti->pegawai_id, 'Status cuti berubah',
            'Pengajuan '.$cuti->jenis_cuti.' kini berstatus '.$cuti->status_pengajuan.'.', route('cuti.index'));

        return back()->with('sukses', 'Pengajuan cuti disetujui: '.$cuti->status_pengajuan.'.');
    }

    public function tolak(Request $request, PengajuanCuti $cuti): RedirectResponse
    {
        $u = $request->user();
        abort_unless($u->isSuperadmin() || $u->isAdminKepegawaian()
            || ($u->isPimpinanUnit() && $u->bisaLihatUnit($cuti->pegawai->unit_kerja_id)), 403);
        $data = $request->validate(['catatan' => ['required', 'string']], ['catatan.required' => 'Alasan penolakan wajib diisi.']);
        $cuti->update(['status_pengajuan' => 'Ditolak'] + $data);
        AuditLog::catat('Tolak', 'PengajuanCuti', $cuti->id, $cuti->pegawai->nama_lengkap, null, $data);
        Notifikasi::kePegawai($cuti->pegawai_id, 'Cuti ditolak',
            'Pengajuan '.$cuti->jenis_cuti.' ditolak: '.$data['catatan'], route('cuti.index'));

        return back()->with('sukses', 'Pengajuan cuti ditolak.');
    }
}
