<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label {{ $aset->kode_aset }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 print:bg-white">
<div class="w-72 rounded-2xl border-2 border-slate-900 bg-white p-6 text-center">
    <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Aset Perusahaan</p>
    <div class="my-4 flex justify-center">{!! $qr !!}</div>
    <p class="text-lg font-bold">{{ $aset->kode_aset }}</p>
    <p class="text-sm text-slate-600">{{ $aset->nama }}</p>
    <p class="mt-1 text-xs text-slate-400">{{ $aset->kategori }} · {{ $aset->lokasi }}</p>
    <button onclick="window.print()"
            class="mt-5 w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white print:hidden">
        Cetak Label</button>
</div>
</body>
</html>
