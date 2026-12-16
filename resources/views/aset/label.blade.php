<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Label {{ $aset->kode_aset }}</title>
<style>
    @page { size: 5cm 3cm; margin: 0; }
    body { font-family: Inter, Arial, sans-serif; margin: 0; }
    .label { width: 5cm; height: 3cm; border: 1px solid #1e3a5f; box-sizing: border-box;
             display: flex; align-items: center; gap: 0.2cm; padding: 0.15cm; }
    .label img, .label svg { width: 2.2cm; height: 2.2cm; }
    .kode { font-size: 11pt; font-weight: 700; color: #1e3a5f; }
    .nama { font-size: 8pt; } .unit { font-size: 7pt; color: #555; }
    @media print { .tanpa-cetak { display: none; } }
</style></head>
<body>
<div class="label">
    {!! $qr !!}
    <div>
        <div class="kode">{{ $aset->kode_aset }}</div>
        <div class="nama">{{ $aset->nama_aset }}</div>
        <div class="unit">{{ $aset->unitKerja?->nama_unit }}<br>Barang Milik Negara</div>
    </div>
</div>
<p class="tanpa-cetak"><button onclick="window.print()">Cetak Label 5×3 cm</button></p>
</body></html>
