<?php

namespace App\Http\Controllers;

use App\Exports\TabelExport;
use App\Models\Aset;
use App\Models\AuditLog;
use App\Models\Pegawai;
use App\Models\PemeliharaanAset;
use App\Models\PengajuanCuti;
use App\Models\RiwayatMutasi;
use App\Models\UnitKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Pembuat laporan + 6 laporan siap pakai (Prompt 5). */
class LaporanController extends Controller
{
    /** Definisi sumber data: label kolom => pengambil nilai. */
    private function sumber(Request $request): array
    {
        $user = $request->user();

        return [
            'pegawai' => ['label' => 'Pegawai', 'data' => fn () => Pegawai::terlihatOleh($user)->with(['unitKerja', 'jabatan'])->get(),
                'kolom' => ['nip' => 'NIP', 'nama' => 'Nama Lengkap', 'unit' => 'Unit Kerja', 'jabatan' => 'Jabatan',
                    'golongan' => 'Golongan', 'status' => 'Status Aktif', 'pendidikan' => 'Pendidikan', 'masa_kerja' => 'Masa Kerja (tahun)'],
                'nilai' => fn ($p, $k) => match ($k) {
                    'nama' => $p->nama_dengan_gelar, 'unit' => $p->unitKerja?->nama_unit,
                    'jabatan' => $p->jabatan?->nama_jabatan, 'status' => $p->status_aktif,
                    'pendidikan' => $p->pendidikan_terakhir, 'masa_kerja' => $p->masa_kerja_tahun, default => $p->{$k}
                },
                'grup' => ['unit' => 'Per Unit Kerja', 'golongan' => 'Per Golongan', 'jabatan' => 'Per Jabatan', 'pendidikan' => 'Per Pendidikan'],
                'numerik' => ['masa_kerja']],
            'aset' => ['label' => 'Aset', 'data' => fn () => Aset::terlihatOleh($user)->with(['kategori', 'unitKerja'])->get(),
                'kolom' => ['kode_aset' => 'Kode Aset', 'nama_aset' => 'Nama Aset', 'kategori' => 'Kategori',
                    'kelompok' => 'Kelompok BMN', 'unit' => 'Unit Kerja', 'kondisi' => 'Kondisi', 'status' => 'Status',
                    'nilai_perolehan' => 'Nilai Perolehan', 'nilai_buku' => 'Nilai Buku'],
                'nilai' => fn ($a, $k) => match ($k) {
                    'kategori' => $a->kategori?->nama_kategori,
                    'kelompok' => $a->kategori?->kelompok_bmn, 'unit' => $a->unitKerja?->nama_unit,
                    'status' => $a->status_aset, 'nilai_buku' => (float) $a->hitungNilaiBuku(),
                    'nilai_perolehan' => (float) $a->nilai_perolehan, default => $a->{$k}
                },
                'grup' => ['unit' => 'Per Unit Kerja', 'kategori' => 'Per Kategori', 'kelompok' => 'Per Kelompok BMN', 'kondisi' => 'Per Kondisi'],
                'numerik' => ['nilai_perolehan', 'nilai_buku']],
            'mutasi' => ['label' => 'Mutasi', 'data' => fn () => RiwayatMutasi::terlihatOleh($user)->with(['pegawai', 'unitTujuan'])->get(),
                'kolom' => ['pegawai' => 'Pegawai', 'jenis_mutasi' => 'Jenis Mutasi', 'unit_tujuan' => 'Unit Tujuan',
                    'tmt' => 'TMT', 'status' => 'Status Pengajuan'],
                'nilai' => fn ($m, $k) => match ($k) {
                    'pegawai' => $m->pegawai?->nama_lengkap,
                    'unit_tujuan' => $m->unitTujuan?->nama_unit, 'tmt' => $m->tmt?->format('Y-m-d'),
                    'status' => $m->status_pengajuan, default => $m->{$k}
                },
                'grup' => ['jenis_mutasi' => 'Per Jenis Mutasi', 'status' => 'Per Status'], 'numerik' => []],
            'cuti' => ['label' => 'Cuti', 'data' => fn () => PengajuanCuti::terlihatOleh($user)->with('pegawai')->get(),
                'kolom' => ['pegawai' => 'Pegawai', 'jenis_cuti' => 'Jenis Cuti', 'tanggal_mulai' => 'Mulai',
                    'jumlah_hari_kerja' => 'Hari Kerja', 'status' => 'Status'],
                'nilai' => fn ($c, $k) => match ($k) {
                    'pegawai' => $c->pegawai?->nama_lengkap,
                    'tanggal_mulai' => $c->tanggal_mulai?->format('Y-m-d'), 'status' => $c->status_pengajuan,
                    default => $c->{$k}
                },
                'grup' => ['jenis_cuti' => 'Per Jenis Cuti', 'status' => 'Per Status'], 'numerik' => ['jumlah_hari_kerja']],
            'pemeliharaan' => ['label' => 'Pemeliharaan', 'data' => fn () => PemeliharaanAset::with('aset.unitKerja')->get(),
                'kolom' => ['aset' => 'Aset', 'unit' => 'Unit Kerja', 'jenis_pemeliharaan' => 'Jenis',
                    'status' => 'Status', 'biaya' => 'Biaya'],
                'nilai' => fn ($p, $k) => match ($k) {
                    'aset' => $p->aset?->nama_aset,
                    'unit' => $p->aset?->unitKerja?->nama_unit, 'status' => $p->status_pemeliharaan,
                    'biaya' => (float) $p->biaya, default => $p->{$k}
                },
                'grup' => ['unit' => 'Per Unit Kerja', 'jenis_pemeliharaan' => 'Per Jenis', 'status' => 'Per Status'],
                'numerik' => ['biaya']],
        ];
    }

    public function index(Request $request): View
    {
        Gate::authorize('ekspor-data');
        $sumber = $this->sumber($request);
        $kunci = array_key_exists($request->input('sumber'), $sumber) ? $request->input('sumber') : 'pegawai';
        $def = $sumber[$kunci];
        $kolomDipilih = array_values(array_intersect((array) $request->input('kolom', array_keys($def['kolom'])), array_keys($def['kolom'])));
        if (! $kolomDipilih) {
            $kolomDipilih = array_keys($def['kolom']);
        }
        $grup = array_key_exists($request->input('grup'), $def['grup']) ? $request->input('grup') : array_key_first($def['grup']);
        $agregasi = in_array($request->input('agregasi'), ['jumlah', 'rata_rata', 'total', 'minimum', 'maksimum'], true)
            ? $request->input('agregasi') : 'jumlah';
        $kolomNumerik = in_array($request->input('kolom_numerik'), $def['numerik'], true)
            ? $request->input('kolom_numerik') : ($def['numerik'][0] ?? null);

        $data = ($def['data'])();
        if ($request->filled('unit_kerja_id')) {
            $ids = UnitKerja::idBesertaTurunan($request->integer('unit_kerja_id'));
            $data = $data->filter(fn ($r) => in_array($r->unit_kerja_id ?? $r->pegawai?->unit_kerja_id ?? $r->aset?->unit_kerja_id, $ids, true));
        }
        $baris = $data->map(fn ($r) => collect($kolomDipilih)->map(fn ($k) => ($def['nilai'])($r, $k))->all())->values();
        $pivot = $data->groupBy(fn ($r) => ($def['nilai'])($r, $grup) ?? '-')->map(function ($grupData) use ($def, $agregasi, $kolomNumerik) {
            if ($agregasi === 'jumlah' || ! $kolomNumerik) {
                return $grupData->count();
            }
            $nilai = $grupData->map(fn ($r) => (float) ($def['nilai'])($r, $kolomNumerik));

            return match ($agregasi) {
                'total' => $nilai->sum(), 'rata_rata' => round($nilai->avg(), 2),
                'minimum' => $nilai->min(), 'maksimum' => $nilai->max()
            };
        })->sortDesc();

        return view('laporan.index', [
            'sumber' => collect($sumber)->map(fn ($s) => $s['label']), 'kunci' => $kunci, 'def' => $def,
            'kolomDipilih' => $kolomDipilih, 'grup' => $grup, 'agregasi' => $agregasi, 'kolomNumerik' => $kolomNumerik,
            'baris' => $baris, 'pivot' => $pivot,
            'unitKerja' => UnitKerja::orderBy('nama_unit')->get(['id', 'nama_unit']),
            'siapPakai' => $this->daftarSiapPakai(),
        ]);
    }

    public function ekspor(Request $request): BinaryFileResponse|Response
    {
        Gate::authorize('ekspor-data');
        $format = $request->input('format', 'excel');
        if ($request->filled('siap_pakai')) {
            [$judul, $kolom, $baris] = $this->siapPakai($request, $request->input('siap_pakai'));
        } else {
            $sumber = $this->sumber($request);
            $kunci = array_key_exists($request->input('sumber'), $sumber) ? $request->input('sumber') : 'pegawai';
            $def = $sumber[$kunci];
            $kolomDipilih = array_values(array_intersect((array) $request->input('kolom', array_keys($def['kolom'])), array_keys($def['kolom'])));
            $judul = 'Laporan '.$def['label'];
            $kolom = collect($kolomDipilih)->map(fn ($k) => $def['kolom'][$k])->all();
            $baris = ($def['data'])()->map(fn ($r) => collect($kolomDipilih)->map(fn ($k) => ($def['nilai'])($r, $k))->all())->all();
        }
        AuditLog::catat('Ekspor', 'Laporan', null, $judul.' ('.strtoupper($format).', '.count($baris).' baris)');
        $namaBerkas = str($judul)->slug();

        return match ($format) {
            'csv' => Excel::download(new TabelExport($kolom, $baris), $namaBerkas.'.csv', \Maatwebsite\Excel\Excel::CSV),
            'pdf' => Pdf::loadView('laporan.pdf', ['judul' => $judul, 'kolom' => $kolom, 'baris' => $baris])
                ->setPaper('a4', 'landscape')->download($namaBerkas.'.pdf'),
            default => Excel::download(new TabelExport($kolom, $baris), $namaBerkas.'.xlsx'),
        };
    }

    private function daftarSiapPakai(): array
    {
        return [
            'duk' => 'Daftar Urut Kepangkatan (DUK)',
            'rekap-unit-golongan' => 'Rekapitulasi Pegawai per Unit Kerja dan Golongan',
            'nominatif-pensiun' => 'Daftar Nominatif Pegawai Akan Pensiun 5 Tahun ke Depan',
            'kib' => 'Kartu Inventaris Barang (KIB) per Unit Kerja',
            'penyusutan' => 'Laporan Penyusutan Aset Tahunan',
            'rekap-cuti' => 'Rekapitulasi Cuti Pegawai per Tahun',
        ];
    }

    /** @return array{string, array, array} judul, kolom, baris */
    private function siapPakai(Request $request, string $kunci): array
    {
        $user = $request->user();

        return match ($kunci) {
            'duk' => ['Daftar Urut Kepangkatan (DUK)',
                ['No', 'NIP', 'Nama Lengkap', 'Pangkat', 'Golongan', 'TMT Golongan', 'Jabatan', 'Unit Kerja', 'Masa Kerja'],
                Pegawai::terlihatOleh($user)->with(['unitKerja', 'jabatan'])->where('status_aktif', 'Aktif')
                    ->orderByDesc('golongan')->orderByDesc('masa_kerja_tahun')->get()
                    ->map(fn ($p, $i) => [$i + 1, $p->nip, $p->nama_dengan_gelar, $p->pangkat, $p->golongan,
                        $p->tmt_golongan?->format('Y-m-d'), $p->jabatan?->nama_jabatan, $p->unitKerja?->nama_unit, $p->masaKerja()])->all()],
            'rekap-unit-golongan' => $this->rekapUnitGolongan($request),
            'nominatif-pensiun' => ['Daftar Nominatif Pegawai Akan Pensiun 5 Tahun ke Depan',
                ['NIP', 'Nama Lengkap', 'Unit Kerja', 'Jabatan', 'Tanggal Lahir', 'Tanggal Pensiun'],
                Pegawai::terlihatOleh($user)->with(['unitKerja', 'jabatan'])
                    ->whereBetween('tanggal_pensiun', [today(), today()->addYears(5)])->orderBy('tanggal_pensiun')->get()
                    ->map(fn ($p) => [$p->nip, $p->nama_dengan_gelar, $p->unitKerja?->nama_unit, $p->jabatan?->nama_jabatan,
                        $p->tanggal_lahir->format('Y-m-d'), $p->tanggal_pensiun->format('Y-m-d')])->all()],
            'kib' => ['Kartu Inventaris Barang (KIB) per Unit Kerja',
                ['Unit Kerja', 'Kode Aset', 'Nama Aset', 'Merk', 'Tahun Perolehan', 'Nilai Perolehan', 'Nilai Buku', 'Kondisi', 'Lokasi'],
                Aset::terlihatOleh($user)->with('unitKerja')->orderBy('unit_kerja_id')->orderBy('kode_aset')->get()
                    ->map(fn ($a) => [$a->unitKerja?->nama_unit, $a->kode_aset, $a->nama_aset, $a->merk, $a->tahun_perolehan,
                        (float) $a->nilai_perolehan, (float) $a->hitungNilaiBuku(), $a->kondisi, $a->lokasi_detail])->all()],
            'penyusutan' => ['Laporan Penyusutan Aset Tahunan '.date('Y'),
                ['Kode Aset', 'Nama Aset', 'Kategori', 'Umur Ekonomis (tahun)', 'Nilai Perolehan', 'Penyusutan per Tahun', 'Akumulasi Penyusutan', 'Nilai Buku'],
                Aset::terlihatOleh($user)->with('kategori')->orderBy('kode_aset')->get()
                    ->map(fn ($a) => [$a->kode_aset, $a->nama_aset, $a->kategori?->nama_kategori, $a->kategori?->umur_ekonomis_tahun,
                        (float) $a->nilai_perolehan, (float) $a->penyusutanPerTahun(), (float) $a->akumulasiPenyusutan(),
                        (float) $a->hitungNilaiBuku()])->all()],
            'rekap-cuti' => ['Rekapitulasi Cuti Pegawai per Tahun',
                ['Tahun', 'Jenis Cuti', 'Jumlah Pengajuan', 'Total Hari Kerja'],
                PengajuanCuti::terlihatOleh($user)->where('status_pengajuan', 'Disetujui Kepegawaian')->get()
                    ->groupBy(fn ($c) => $c->tanggal_mulai->year.'|'.$c->jenis_cuti)
                    ->map(fn ($g, $k) => [...explode('|', $k), $g->count(), $g->sum('jumlah_hari_kerja')])->values()->all()],
            default => abort(404),
        };
    }

    private function rekapUnitGolongan(Request $request): array
    {
        $golongan = Pegawai::whereNotNull('golongan')->distinct()->orderBy('golongan')->pluck('golongan');
        $data = Pegawai::terlihatOleh($request->user())->with('unitKerja')->get()
            ->groupBy(fn ($p) => $p->unitKerja?->nama_unit ?? '-');
        $baris = $data->map(function ($pegawai, $unit) use ($golongan) {
            return [$unit, ...$golongan->map(fn ($g) => $pegawai->where('golongan', $g)->count())->all(), $pegawai->count()];
        })->values()->all();

        return ['Rekapitulasi Pegawai per Unit Kerja dan Golongan',
            ['Unit Kerja', ...$golongan->all(), 'Total'], $baris];
    }

    public function siapPakaiTampil(Request $request, string $kunci): View
    {
        Gate::authorize('ekspor-data');
        [$judul, $kolom, $baris] = $this->siapPakai($request, $kunci);

        return view('laporan.siap-pakai', ['judul' => $judul, 'kolom' => $kolom, 'baris' => $baris, 'kunci' => $kunci]);
    }
}
