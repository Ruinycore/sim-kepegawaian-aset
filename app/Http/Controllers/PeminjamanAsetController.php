<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\PemeliharaanAset;
use App\Models\PeminjamanAset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeminjamanAsetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PeminjamanAset::class);
        // Tandai terlambat secara otomatis.
        PeminjamanAset::where('status_peminjaman', 'Dipinjam')
            ->where('tanggal_rencana_kembali', '<', today())
            ->update(['status_peminjaman' => 'Terlambat']);
        $q = PeminjamanAset::terlihatOleh($request->user())
            ->with(['aset:id,kode_aset,nama_aset', 'peminjam:id,nama_lengkap'])
            ->when($request->filled('status'), fn ($w) => $w->where('status_peminjaman', $request->input('status')))
            ->latest('tanggal_pinjam');

        return view('peminjaman.index', ['peminjaman' => $q->paginate(25)->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', PeminjamanAset::class);

        return view('peminjaman.form', [
            'asetTersedia' => Aset::terlihatOleh($request->user())->where('status_aset', 'Tersedia')->orderBy('nama_aset')->get(),
            'pegawai' => Pegawai::terlihatOleh($request->user())->orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
            'asetTerpilih' => $request->integer('aset_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PeminjamanAset::class);
        $data = $request->validate([
            'aset_id' => ['required', 'exists:asets,id'],
            'peminjam_id' => ['required', 'exists:pegawais,id'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_rencana_kembali' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'keperluan' => ['required', 'string'],
            'kondisi_saat_pinjam' => ['required', Rule::in(['Baik', 'Rusak Ringan', 'Rusak Berat'])],
            'catatan' => ['nullable', 'string'],
        ]);
        // Pegawai hanya mengajukan untuk dirinya sendiri.
        if ($request->user()->isPegawai()) {
            $data['peminjam_id'] = $request->user()->pegawai_id;
        }
        $aset = Aset::findOrFail($data['aset_id']);
        if ($aset->status_aset !== 'Tersedia') {
            return back()->withInput()->withErrors(['aset_id' => 'Aset tidak tersedia untuk dipinjam.']);
        }
        $pinjam = PeminjamanAset::create($data + ['status_peminjaman' => 'Diajukan']);
        Notifikasi::kePeran('Admin Aset', 'Pengajuan peminjaman baru',
            $pinjam->peminjam->nama_lengkap.' mengajukan peminjaman '.$aset->nama_aset, route('persetujuan.index'));

        return redirect()->route('peminjaman.index')->with('sukses', 'Pengajuan peminjaman berhasil dikirim.');
    }

    public function setujui(Request $request, PeminjamanAset $peminjaman): RedirectResponse
    {
        abort_unless($request->user()->can('setujui-aset'), 403);
        DB::transaction(function () use ($request, $peminjaman) {
            $aset = Aset::lockForUpdate()->findOrFail($peminjaman->aset_id);
            abort_if($aset->status_aset !== 'Tersedia', 422, 'Aset sudah tidak tersedia.');
            $peminjaman->update(['status_peminjaman' => 'Dipinjam',
                'disetujui_oleh' => $request->user()->name, 'tanggal_persetujuan' => today()]);
            $aset->update(['status_aset' => 'Dipinjam', 'penanggung_jawab_id' => $peminjaman->peminjam_id]);
        });
        AuditLog::catat('Setujui', 'PeminjamanAset', $peminjaman->id, $peminjaman->aset->nama_aset);
        Notifikasi::kePegawai($peminjaman->peminjam_id, 'Peminjaman disetujui',
            'Peminjaman '.$peminjaman->aset->nama_aset.' telah disetujui.', route('peminjaman.index'));

        return back()->with('sukses', 'Peminjaman disetujui; status aset menjadi Dipinjam.');
    }

    public function tolak(Request $request, PeminjamanAset $peminjaman): RedirectResponse
    {
        abort_unless($request->user()->can('setujui-aset'), 403);
        $data = $request->validate(['catatan' => ['required', 'string']], ['catatan.required' => 'Alasan penolakan wajib diisi.']);
        $peminjaman->update(['status_peminjaman' => 'Ditolak', 'catatan' => $data['catatan']]);
        AuditLog::catat('Tolak', 'PeminjamanAset', $peminjaman->id, $peminjaman->aset->nama_aset, null, $data);
        Notifikasi::kePegawai($peminjaman->peminjam_id, 'Peminjaman ditolak',
            'Peminjaman '.$peminjaman->aset->nama_aset.' ditolak: '.$data['catatan'], route('peminjaman.index'));

        return back()->with('sukses', 'Pengajuan peminjaman ditolak.');
    }

    public function kembalikan(Request $request, PeminjamanAset $peminjaman): RedirectResponse
    {
        $this->authorize('update', $peminjaman);
        $data = $request->validate([
            'kondisi_saat_kembali' => ['required', Rule::in(['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'])],
        ], ['kondisi_saat_kembali.required' => 'Kondisi saat kembali wajib diisi.']);
        DB::transaction(function () use ($peminjaman, $data) {
            $hilang = $data['kondisi_saat_kembali'] === 'Hilang';
            $peminjaman->update(['status_peminjaman' => $hilang ? 'Hilang' : 'Dikembalikan',
                'tanggal_kembali_aktual' => today(), 'kondisi_saat_kembali' => $data['kondisi_saat_kembali']]);
            $aset = $peminjaman->aset;
            $aset->update(['status_aset' => $hilang ? 'Dihapuskan' : 'Tersedia',
                'kondisi' => $hilang ? $aset->kondisi : $data['kondisi_saat_kembali'],
                'penanggung_jawab_id' => null]);
            // Kondisi menurun -> catatan pemeliharaan otomatis.
            $tingkat = ['Baik' => 0, 'Rusak Ringan' => 1, 'Rusak Berat' => 2, 'Hilang' => 3];
            if ($tingkat[$data['kondisi_saat_kembali']] > $tingkat[$peminjaman->kondisi_saat_pinjam]) {
                PemeliharaanAset::create(['aset_id' => $aset->id, 'jenis_pemeliharaan' => 'Korektif',
                    'tanggal_mulai' => today(),
                    'deskripsi_kerusakan' => 'Kondisi menurun setelah peminjaman oleh '.$peminjaman->peminjam->nama_lengkap
                        .': '.$peminjaman->kondisi_saat_pinjam.' menjadi '.$data['kondisi_saat_kembali'],
                    'status_pemeliharaan' => 'Dijadwalkan', 'dilaporkan_oleh_id' => $peminjaman->peminjam_id]);
            }
        });

        return back()->with('sukses', 'Pengembalian aset berhasil dicatat.');
    }
}
