<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
    .kop { text-align: center; border-bottom: 3px double #1e3a5f; padding-bottom: 8px; margin-bottom: 14px; }
    .kop .instansi { font-size: 15px; font-weight: bold; color: #1e3a5f; letter-spacing: 1px; }
    h1 { font-size: 13px; text-align: center; color: #1e3a5f; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1e3a5f; color: #fff; padding: 5px 6px; text-align: left; font-size: 9px; }
    td { border-bottom: 1px solid #e2e8f0; padding: 4px 6px; }
    .kanan { text-align: right; }
</style></head>
<body>
<div class="kop"><div class="instansi">INSTANSI PEMERINTAH</div>
<div>Jalan Merdeka Nomor 1, Jakarta Pusat</div></div>
<h1>Laporan Daftar Aset (Barang Milik Negara)</h1>
<p style="text-align:center">Dicetak pada {{ \App\Support\Format::tanggal(now()) }}</p>
<table>
    <thead><tr><th>Kode</th><th>Nama Aset</th><th>Unit Kerja</th><th>Kondisi</th><th>Status</th><th class="kanan">Nilai Perolehan</th><th class="kanan">Nilai Buku</th></tr></thead>
    <tbody>
    @foreach ($aset as $a)
        <tr><td>{{ $a->kode_aset }}</td><td>{{ $a->nama_aset }}</td><td>{{ $a->unitKerja?->nama_unit }}</td>
            <td>{{ $a->kondisi }}</td><td>{{ $a->status_aset }}</td>
            <td class="kanan">{{ \App\Support\Format::rupiah($a->nilai_perolehan) }}</td>
            <td class="kanan">{{ \App\Support\Format::rupiah($a->hitungNilaiBuku()) }}</td></tr>
    @endforeach
    <tr><td colspan="6" style="font-weight:bold">Total Nilai Buku</td>
        <td class="kanan" style="font-weight:bold">{{ \App\Support\Format::rupiah($totalBuku) }}</td></tr>
    </tbody>
</table>
</body></html>
