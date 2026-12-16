<?php

namespace App\Http\Controllers;

use App\Exports\TabelExport;
use App\Models\AuditLog;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PegawaiController extends Controller
{
    private const KOLOM_URUT = ['nip', 'nama_lengkap', 'golongan', 'status_aktif', 'tanggal_lahir', 'tanggal_pensiun'];

    private function kueriTersaring(Request $request)
    {
        $q = Pegawai::terlihatOleh($request->user())
            ->with(['unitKerja:id,nama_unit', 'jabatan:id,nama_jabatan'])
            ->cari($request->string('cari')->toString() ?: null);
        foreach (['unit_kerja_id', 'jabatan_id', 'golongan', 'status_kepegawaian', 'status_aktif', 'jenis_kelamin', 'pendidikan_terakhir'] as $f) {
            $q->when($request->filled($f), fn ($w) => $w->where($f, $request->input($f)));
        }
        $urut = in_array($request->input('urut'), self::KOLOM_URUT, true) ? $request->input('urut') : 'nama_lengkap';

        return $q->orderBy($urut, $request->input('arah') === 'desc' ? 'desc' : 'asc');
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pegawai::class);

        return view('pegawai.index', [
            'pegawai' => $this->kueriTersaring($request)->paginate(25)->withQueryString(),
            'unitKerja' => UnitKerja::orderBy('nama_unit')->get(['id', 'nama_unit']),
            'jabatan' => Jabatan::orderBy('nama_jabatan')->get(['id', 'nama_jabatan']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Pegawai::class);

        return view('pegawai.form', ['pegawai' => new Pegawai,
            'unitKerja' => UnitKerja::orderBy('nama_unit')->get(), 'jabatan' => Jabatan::orderBy('nama_jabatan')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Pegawai::class);
        $data = $this->validasi($request);
        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request->file('foto'), 'foto-pegawai');
        }
        $pegawai = Pegawai::create($data);

        return redirect()->route('pegawai.show', $pegawai)->with('sukses', 'Data pegawai '.$pegawai->nama_lengkap.' berhasil ditambahkan.');
    }

    public function show(Request $request, Pegawai $pegawai): View
    {
        $this->authorize('view', $pegawai);
        AuditLog::catat('Lihat Detail', 'Pegawai', $pegawai->id, $pegawai->nama_lengkap);
        $pegawai->load(['unitKerja', 'jabatan', 'dokumen' => fn ($q) => $q->latest(),
            'riwayatMutasi' => fn ($q) => $q->with(['unitAsal', 'unitTujuan', 'jabatanAsal', 'jabatanTujuan'])->latest('tmt'),
            'pengajuanCuti' => fn ($q) => $q->latest('tanggal_mulai')]);

        return view('pegawai.show', ['pegawai' => $pegawai,
            'sisaCuti' => PengajuanCuti::sisaKuota($pegawai->id)]);
    }

    public function edit(Pegawai $pegawai): View
    {
        $this->authorize('update', $pegawai);

        return view('pegawai.form', ['pegawai' => $pegawai,
            'unitKerja' => UnitKerja::orderBy('nama_unit')->get(), 'jabatan' => Jabatan::orderBy('nama_jabatan')->get()]);
    }

    public function update(Request $request, Pegawai $pegawai): RedirectResponse
    {
        $this->authorize('update', $pegawai);
        // Pegawai biasa hanya boleh mengubah data kontak dirinya.
        if ($request->user()->isPegawai()) {
            $data = $request->validate(['alamat' => ['nullable', 'string'], 'email' => ['nullable', 'email'],
                'no_hp' => ['nullable', 'string', 'max:30'], 'foto' => $this->aturanFoto()]);
        } else {
            $data = $this->validasi($request, $pegawai);
        }
        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFoto($request->file('foto'), 'foto-pegawai');
        }
        $pegawai->update($data);

        return redirect()->route('pegawai.show', $pegawai)->with('sukses', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        $this->authorize('delete', $pegawai);
        $nama = $pegawai->nama_lengkap;
        $pegawai->delete(); // penghapusan lunak

        return redirect()->route('pegawai.index')->with('sukses', 'Data pegawai '.$nama.' dipindahkan ke Data Terhapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        Gate::authorize('ekspor-data');
        $baris = $this->kueriTersaring($request)->get()->map(fn (Pegawai $p) => [
            $p->nip, $p->nama_dengan_gelar, $p->jabatan?->nama_jabatan, $p->unitKerja?->nama_unit,
            $p->golongan, $p->pangkat, $p->status_kepegawaian, $p->status_aktif,
            $p->tanggal_lahir->format('Y-m-d'), $p->tanggal_pensiun?->format('Y-m-d'), $p->masaKerja(),
        ])->all();
        AuditLog::catat('Ekspor', 'Pegawai', null, 'Ekspor Excel data pegawai ('.count($baris).' baris)');

        return Excel::download(new TabelExport(
            ['NIP', 'Nama Lengkap', 'Jabatan', 'Unit Kerja', 'Golongan', 'Pangkat', 'Status Kepegawaian', 'Status Aktif', 'Tanggal Lahir', 'Tanggal Pensiun', 'Masa Kerja'],
            $baris), 'data-pegawai.xlsx');
    }

    public function templateImpor(): BinaryFileResponse
    {
        Gate::authorize('ekspor-data');

        return Excel::download(new TabelExport(
            ['nip', 'nama_lengkap', 'gelar_depan', 'gelar_belakang', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama', 'status_pernikahan', 'alamat', 'email', 'no_hp', 'kode_unit', 'kode_jabatan', 'status_kepegawaian', 'golongan', 'pangkat', 'tmt_cpns', 'pendidikan_terakhir', 'jurusan', 'nama_institusi', 'tahun_lulus'],
            [['199001012015041001', 'Contoh Nama', null, 'S.Kom.', '3171000000000001', 'Jakarta', '1990-01-01', 'Laki-laki', 'Islam', 'Kawin', 'Jl. Contoh No. 1', 'contoh@instansi.go.id', '081200000000', 'BAG-KEPEG', 'ANKEPEG', 'PNS', 'III/a', 'Penata Muda', '2015-04-01', 'S1', 'Teknik Informatika', 'Universitas Indonesia', 2014]]),
            'template-impor-pegawai.xlsx');
    }

    /** Unggah Excel -> pratinjau + validasi per baris (belum disimpan). */
    public function imporPratinjau(Request $request): View|RedirectResponse
    {
        $this->authorize('create', Pegawai::class);
        $request->validate(['berkas' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']]);
        $lembar = Excel::toArray([], $request->file('berkas'))[0] ?? [];
        if (count($lembar) < 2) {
            return back()->withErrors(['berkas' => 'Berkas kosong atau hanya berisi judul kolom.']);
        }
        $judul = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($lembar));
        $unitPerKode = UnitKerja::pluck('id', 'kode_unit');
        $jabatanPerKode = Jabatan::pluck('id', 'kode_jabatan');
        $nipAda = Pegawai::withTrashed()->pluck('nip')->flip();
        $hasil = [];
        foreach ($lembar as $i => $sel) {
            if (collect($sel)->filter(fn ($v) => $v !== null && $v !== '')->isEmpty()) {
                continue;
            }
            $baris = [];
            foreach ($judul as $k => $kolom) {
                $baris[$kolom] = isset($sel[$k]) ? trim((string) $sel[$k]) : null;
            }
            $masalah = [];
            $nip = $baris['nip'] ?? '';
            if (! preg_match('/^\d{18}$/', $nip)) {
                $masalah[] = 'NIP harus 18 digit angka';
            } elseif ($nipAda->has($nip)) {
                $masalah[] = 'NIP duplikat (sudah terdaftar)';
            }
            if (empty($baris['nama_lengkap'])) {
                $masalah[] = 'Nama lengkap kosong';
            }
            foreach (['tanggal_lahir', 'tmt_cpns'] as $tgl) {
                if (! empty($baris[$tgl])) {
                    try {
                        $baris[$tgl] = Carbon::parse($baris[$tgl])->toDateString();
                    } catch (\Throwable) {
                        $masalah[] = "Format {$tgl} tidak valid";
                    }
                }
            }
            if (empty($baris['tanggal_lahir'])) {
                $masalah[] = 'Tanggal lahir kosong';
            }
            $baris['unit_kerja_id'] = $unitPerKode[$baris['kode_unit'] ?? ''] ?? null;
            if (! $baris['unit_kerja_id']) {
                $masalah[] = 'Unit kerja tidak ditemukan: '.($baris['kode_unit'] ?? '-');
            }
            $baris['jabatan_id'] = $jabatanPerKode[$baris['kode_jabatan'] ?? ''] ?? null;
            if (! $baris['jabatan_id']) {
                $masalah[] = 'Jabatan tidak ditemukan: '.($baris['kode_jabatan'] ?? '-');
            }
            if (! empty($baris['nik']) && ! preg_match('/^\d{16}$/', $baris['nik'])) {
                $masalah[] = 'NIK harus 16 digit';
            }
            if (! empty($baris['email']) && ! filter_var($baris['email'], FILTER_VALIDATE_EMAIL)) {
                $masalah[] = 'Format email tidak valid';
            }
            $hasil[] = ['nomor' => $i + 2, 'data' => $baris, 'masalah' => $masalah, 'valid' => $masalah === []];
            if ($masalah === []) {
                $nipAda[$nip] = true;
            } // duplikat di dalam berkas ikut tertandai
        }
        $request->session()->put('impor_pegawai', $hasil);

        return view('pegawai.impor-pratinjau', ['hasil' => $hasil]);
    }

    /** Impor hanya baris valid yang dipilih pengguna. */
    public function imporSimpan(Request $request): RedirectResponse
    {
        $this->authorize('create', Pegawai::class);
        $hasil = $request->session()->pull('impor_pegawai', []);
        $dipilih = collect($request->input('baris', []))->map(fn ($v) => (int) $v);
        $kolom = (new Pegawai)->getFillable();
        $jumlah = 0;
        foreach ($hasil as $r) {
            if (! $r['valid'] || ! $dipilih->contains($r['nomor'])) {
                continue;
            }
            $data = array_intersect_key($r['data'], array_flip($kolom));
            $data = array_filter($data, fn ($v) => $v !== null && $v !== '');
            Pegawai::create($data + ['status_aktif' => 'Aktif']);
            $jumlah++;
        }

        return redirect()->route('pegawai.index')->with('sukses', $jumlah.' data pegawai berhasil diimpor.');
    }

    private function validasi(Request $request, ?Pegawai $pegawai = null): array
    {
        return $request->validate([
            'nip' => ['required', 'digits:18', Rule::unique('pegawais', 'nip')->ignore($pegawai)],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:50'], 'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'nik' => ['nullable', 'digits:16', Rule::unique('pegawais', 'nik')->ignore($pegawai)],
            'tempat_lahir' => ['nullable', 'string'], 'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'agama' => ['nullable', Rule::in(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'])],
            'status_pernikahan' => ['nullable', Rule::in(['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'])],
            'alamat' => ['nullable', 'string'], 'email' => ['nullable', 'email'], 'no_hp' => ['nullable', 'string', 'max:30'],
            'foto' => $this->aturanFoto(),
            'unit_kerja_id' => ['required', 'exists:unit_kerjas,id'],
            'jabatan_id' => ['required', 'exists:jabatans,id'],
            'status_kepegawaian' => ['required', Rule::in(['PNS', 'PPPK', 'Honorer', 'Kontrak'])],
            'golongan' => ['nullable', Rule::in(['I/a', 'I/b', 'I/c', 'I/d', 'II/a', 'II/b', 'II/c', 'II/d', 'III/a', 'III/b', 'III/c', 'III/d', 'IV/a', 'IV/b', 'IV/c', 'IV/d', 'IV/e'])],
            'pangkat' => ['nullable', 'string'],
            'tmt_cpns' => ['nullable', 'date'], 'tmt_pns' => ['nullable', 'date'], 'tmt_golongan' => ['nullable', 'date'],
            'status_aktif' => ['required', Rule::in(['Aktif', 'Cuti', 'Tugas Belajar', 'Pensiun', 'Mutasi Keluar', 'Nonaktif'])],
            'pendidikan_terakhir' => ['nullable', Rule::in(['SD', 'SMP', 'SMA/SMK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'])],
            'jurusan' => ['nullable', 'string'], 'nama_institusi' => ['nullable', 'string'],
            'tahun_lulus' => ['nullable', 'integer', 'between:1950,2100'],
            'npwp' => ['nullable', 'string', 'max:30'], 'nama_bank' => ['nullable', 'string'],
            'nomor_rekening' => ['nullable', 'string', 'max:40'],
        ], [
            'nip.digits' => 'NIP harus tepat 18 digit angka.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
        ]);
    }
}
