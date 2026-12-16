<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\DokumenPegawai;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\PemeliharaanAset;
use App\Models\PeminjamanAset;
use App\Models\UnitKerja;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $unitId = $request->integer('unit_kerja_id') ?: null;
        $unitIds = $unitId ? UnitKerja::idBesertaTurunan($unitId) : null;

        $pegawaiQ = Pegawai::terlihatOleh($user)->when($unitIds, fn ($q) => $q->whereIn('unit_kerja_id', $unitIds));
        $asetQ = Aset::terlihatOleh($user)->when($unitIds, fn ($q) => $q->whereIn('unit_kerja_id', $unitIds));

        // KPI
        $totalPegawaiAktif = (clone $pegawaiQ)->where('status_aktif', 'Aktif')->count();
        $bulanLalu = (clone $pegawaiQ)->where('status_aktif', 'Aktif')
            ->where(fn ($q) => $q->whereNull('tmt_cpns')->orWhere('tmt_cpns', '<=', Carbon::today()->subMonth()->endOfMonth()))->count();
        $perubahanPegawai = $bulanLalu > 0 ? round(($totalPegawaiAktif - $bulanLalu) / $bulanLalu * 100, 1) : 0;
        $totalAset = (clone $asetQ)->count();
        $totalNilaiBuku = (float) (clone $asetQ)->sum('nilai_buku');
        $asetRusak = (clone $asetQ)->where('kondisi', '!=', 'Baik')->count();
        $menunggu = PersetujuanController::jumlahMenunggu($user);

        // Panel Perlu Perhatian
        $peringatan = [
            'dokumen' => DokumenPegawai::with('pegawai:id,nama_lengkap')
                ->whereBetween('tanggal_kedaluwarsa', [today(), today()->addDays(90)])->orderBy('tanggal_kedaluwarsa')->limit(5)->get(),
            'pensiun' => (clone $pegawaiQ)->where('status_aktif', 'Aktif')
                ->whereBetween('tanggal_pensiun', [today(), today()->addMonths(12)])->orderBy('tanggal_pensiun')->limit(5)->get(),
            'terlambat' => PeminjamanAset::terlihatOleh($user)->with(['aset:id,nama_aset', 'peminjam:id,nama_lengkap'])
                ->whereIn('status_peminjaman', ['Dipinjam', 'Terlambat'])->where('tanggal_rencana_kembali', '<', today())->limit(5)->get(),
            'pemeliharaan' => PemeliharaanAset::with('aset:id,nama_aset')
                ->where('jenis_pemeliharaan', 'Preventif')->where('status_pemeliharaan', 'Dijadwalkan')
                ->where('tanggal_mulai', '<', today())->limit(5)->get(),
            'kuota' => Jabatan::withCount(['pegawai as terisi' => fn ($q) => $q->where('status_aktif', 'Aktif')])
                ->get()->filter(fn ($j) => $j->terisi > $j->kuota_formasi)->values(),
        ];

        // Grafik kepegawaian
        // Tren kumulatif dari satu kueri (dikelompokkan per bulan TMT CPNS).
        $tmtPerBulan = (clone $pegawaiQ)->where('status_aktif', 'Aktif')->whereNotNull('tmt_cpns')
            ->pluck('tmt_cpns')->countBy(fn ($tgl) => Carbon::parse($tgl)->format('Y-m'));
        $tanpaTmt = (clone $pegawaiQ)->where('status_aktif', 'Aktif')->whereNull('tmt_cpns')->count();
        $trenLabel = [];
        $trenPegawai = [];
        $trenRata = [];
        for ($i = 11; $i >= 0; $i--) {
            $akhir = Carbon::today()->subMonths($i)->endOfMonth();
            $trenLabel[] = $akhir->translatedFormat('M Y');
            $trenPegawai[] = $tanpaTmt + $tmtPerBulan
                ->filter(fn ($total, $bulan) => $bulan <= $akhir->format('Y-m'))->sum();
        }
        foreach ($trenPegawai as $i => $v) {
            $jendela = array_slice($trenPegawai, max(0, $i - 2), min(3, $i + 1));
            $trenRata[] = round(array_sum($jendela) / count($jendela), 1);
        }
        $perGolongan = (clone $pegawaiQ)->whereNotNull('golongan')
            ->selectRaw('golongan, status_kepegawaian, count(*) as total')->groupBy('golongan', 'status_kepegawaian')->get();
        $golonganLabel = $perGolongan->pluck('golongan')->unique()->sort()->values();
        $golonganSeri = [];
        foreach (['PNS', 'PPPK', 'Honorer', 'Kontrak'] as $st) {
            $golonganSeri[$st] = $golonganLabel->map(fn ($g) => (int) ($perGolongan->firstWhere(fn ($r) => $r->golongan === $g && $r->status_kepegawaian === $st)?->total ?? 0))->all();
        }
        $piramidaLabel = [];
        $piramidaL = [];
        $piramidaP = [];
        $semuaPegawai = (clone $pegawaiQ)->get(['tanggal_lahir', 'jenis_kelamin']);
        for ($awal = 20; $awal <= 60; $awal += 5) {
            $piramidaLabel[] = $awal.'–'.($awal + 4);
            $dalam = $semuaPegawai->filter(fn ($p) => $p->umur() >= $awal && $p->umur() <= $awal + 4);
            $piramidaL[] = -$dalam->where('jenis_kelamin', 'Laki-laki')->count();
            $piramidaP[] = $dalam->where('jenis_kelamin', 'Perempuan')->count();
        }
        $pendidikan = (clone $pegawaiQ)->whereNotNull('pendidikan_terakhir')
            ->selectRaw('pendidikan_terakhir, count(*) as total')->groupBy('pendidikan_terakhir')->orderByDesc('total')->get();
        $perUnit = (clone $pegawaiQ)->join('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->selectRaw('unit_kerjas.nama_unit, count(*) as total')->groupBy('unit_kerjas.nama_unit')
            ->orderByDesc('total')->limit(10)->get();

        // Grafik aset
        $kondisi = (clone $asetQ)->selectRaw('kondisi, count(*) as total')->groupBy('kondisi')->pluck('total', 'kondisi');
        $perKelompok = (clone $asetQ)->join('kategori_asets', 'kategori_asets.id', '=', 'asets.kategori_id')
            ->selectRaw('kategori_asets.kelompok_bmn, sum(asets.nilai_perolehan) as total')
            ->groupBy('kategori_asets.kelompok_bmn')->orderByDesc('total')->get();
        $trenBukuLabel = [];
        $trenBuku = [];
        $semuaAset = (clone $asetQ)->with('kategori')->get();
        for ($tahun = (int) date('Y') - 4; $tahun <= (int) date('Y'); $tahun++) {
            $trenBukuLabel[] = (string) $tahun;
            $trenBuku[] = round($semuaAset->filter(fn ($a) => ($a->tahun_perolehan ?: $tahun) <= $tahun)
                ->sum(fn ($a) => (float) $a->hitungNilaiBuku($tahun)));
        }
        $unitNilaiAset = (clone $asetQ)->join('unit_kerjas', 'unit_kerjas.id', '=', 'asets.unit_kerja_id')
            ->selectRaw('unit_kerjas.nama_unit, sum(asets.nilai_buku) as total')->groupBy('unit_kerjas.nama_unit')
            ->orderByDesc('total')->limit(10)->get();
        $biayaPerBulan = PemeliharaanAset::whereNotNull('tanggal_mulai')->get(['tanggal_mulai', 'biaya'])
            ->groupBy(fn ($p) => $p->tanggal_mulai->format('Y-m'))
            ->map(fn ($g) => $g->sum('biaya'));
        $biayaLabel = [];
        $biayaBulan = [];
        for ($i = 11; $i >= 0; $i--) {
            $bulan = Carbon::today()->subMonths($i);
            $biayaLabel[] = $bulan->translatedFormat('M Y');
            $biayaBulan[] = (float) ($biayaPerBulan[$bulan->format('Y-m')] ?? 0);
        }

        // Kesimpulan otomatis dari data.
        $rasioAset = $totalPegawaiAktif > 0 ? round($totalAset / $totalPegawaiAktif, 1) : 0;
        $golTerbanyak = $perGolongan->groupBy('golongan')->map->sum('total')->sortDesc()->keys()->first() ?? '-';
        $usiaRata = $semuaPegawai->count() ? round($semuaPegawai->avg(fn ($p) => $p->umur())) : 0;
        $pensiun3Tahun = (clone $pegawaiQ)->whereBetween('tanggal_pensiun', [today(), today()->addYears(3)])->count();
        $kesimpulan = [
            'tren' => 'Jumlah pegawai aktif saat ini '.$totalPegawaiAktif.' orang ('.($perubahanPegawai >= 0 ? 'naik' : 'turun').' '.abs($perubahanPegawai).'% dibanding bulan lalu), dengan rasio aset per pegawai '.$rasioAset.'.',
            'golongan' => 'Golongan terbanyak adalah '.$golTerbanyak.'; usia rata-rata pegawai '.$usiaRata.' tahun dan '.$pensiun3Tahun.' pegawai akan pensiun dalam 3 tahun ke depan.',
            'pendidikan' => 'Pendidikan terakhir terbanyak: '.($pendidikan->first()?->pendidikan_terakhir ?? '-').' ('.($pendidikan->first()?->total ?? 0).' pegawai).',
            'kondisi' => $totalAset > 0 ? round(($kondisi['Baik'] ?? 0) / $totalAset * 100).'% aset dalam kondisi Baik; '.$asetRusak.' aset memerlukan perhatian perbaikan.' : 'Belum ada data aset.',
            'nilaiBuku' => 'Total nilai buku aset saat ini '.Format::rupiah($totalNilaiBuku).' setelah penyusutan.',
            'biaya' => 'Total biaya pemeliharaan 12 bulan terakhir '.Format::rupiah(array_sum($biayaBulan)).'.',
        ];

        return view('dashboard', compact('totalPegawaiAktif', 'perubahanPegawai', 'totalAset', 'totalNilaiBuku',
            'asetRusak', 'menunggu', 'peringatan', 'trenLabel', 'trenPegawai', 'trenRata', 'golonganLabel', 'golonganSeri',
            'piramidaLabel', 'piramidaL', 'piramidaP', 'pendidikan', 'perUnit', 'kondisi', 'perKelompok',
            'trenBukuLabel', 'trenBuku', 'unitNilaiAset', 'biayaLabel', 'biayaBulan', 'kesimpulan')
            + ['unitKerja' => UnitKerja::orderBy('nama_unit')->get(['id', 'nama_unit']), 'unitTerpilih' => $unitId]);
    }
}
