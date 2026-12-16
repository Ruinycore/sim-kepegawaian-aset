<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
    .kop { text-align: center; border-bottom: 3px double #1e3a5f; padding-bottom: 8px; margin-bottom: 14px; }
    .kop .instansi { font-size: 15px; font-weight: bold; color: #1e3a5f; letter-spacing: 1px; }
    .kop .alamat { font-size: 9px; color: #475569; }
    h1 { font-size: 13px; text-align: center; color: #1e3a5f; margin: 0 0 4px; }
    .tanggal { text-align: center; font-size: 9px; color: #475569; margin-bottom: 12px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1e3a5f; color: #fff; padding: 5px 6px; text-align: left; font-size: 9px; }
    td { border-bottom: 1px solid #e2e8f0; padding: 4px 6px; }
    tr:nth-child(even) td { background: #f8fafc; }
</style></head>
<body>
<div class="kop">
    <div class="instansi">INSTANSI PEMERINTAH</div>
    <div class="alamat">Jalan Merdeka Nomor 1, Jakarta Pusat · Telepon (021) 000-0000 · www.instansi.go.id</div>
</div>
<h1>{{ $judul }}</h1>
<p class="tanggal">Dicetak pada {{ \App\Support\Format::tanggal(now()) }}</p>
<table>
    <thead><tr>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach ($baris as $r)
        <tr>@foreach ($r as $sel)<td>{{ is_numeric($sel) && $sel >= 100000 ? \App\Support\Format::rupiah($sel) : $sel }}</td>@endforeach</tr>
    @endforeach
    </tbody>
</table>
</body></html>
