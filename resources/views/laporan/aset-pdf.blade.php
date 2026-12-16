<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        .sub { color: #64748b; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        th { background: #0f172a; color: #fff; font-size: 10px; text-transform: uppercase; }
        .angka { text-align: right; }
        tfoot td { font-weight: bold; background: #f1f5f9; }
    </style>
</head>
<body>
    <h1>Laporan Aset Perusahaan</h1>
    <p class="sub">SIM Kepegawaian &amp; Aset · dicetak {{ now()->translatedFormat('d F Y H:i') }} WIB ·
       nilai buku per {{ now()->translatedFormat('d F Y') }}</p>

    <table>
        <thead>
            <tr>
                <th>Kode</th><th>Nama Aset</th><th>Kategori</th><th>Tgl Perolehan</th>
                <th class="angka">Harga Perolehan</th><th class="angka">Akum. Penyusutan</th>
                <th class="angka">Nilai Buku</th><th>Kondisi</th><th>Status</th><th>Penanggung Jawab</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($asets as $aset)
                <tr>
                    <td>{{ $aset->kode_aset }}</td>
                    <td>{{ $aset->nama }}</td>
                    <td>{{ $aset->kategori }}</td>
                    <td>{{ $aset->tanggal_perolehan->format('d/m/Y') }}</td>
                    <td class="angka">{{ number_format((float) $aset->harga_perolehan, 0, ',', '.') }}</td>
                    <td class="angka">{{ number_format((float) $aset->akumulasiPenyusutan(), 0, ',', '.') }}</td>
                    <td class="angka">{{ number_format((float) $aset->nilaiBuku(), 0, ',', '.') }}</td>
                    <td>{{ str_replace('_', ' ', $aset->kondisi) }}</td>
                    <td>{{ $aset->status }}</td>
                    <td>{{ $aset->penanggungJawab?->nama ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6">Total nilai buku ({{ $asets->count() }} aset)</td>
                <td class="angka">Rp {{ number_format((float) $totalNilaiBuku, 0, ',', '.') }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
