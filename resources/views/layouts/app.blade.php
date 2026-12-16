<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Dashboard') — SIM Kepegawaian &amp; Aset</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased">
@php
    $pengguna = auth()->user();
    $menunggu = $pengguna ? \App\Http\Controllers\PersetujuanController::jumlahMenunggu($pengguna) : 0;
    $notifBelumDibaca = $pengguna ? \App\Models\Notifikasi::where('user_id', $pengguna->id)->whereNull('dibaca_pada')->count() : 0;
    $menu = [
        ['Dashboard', 'dashboard', 'dashboard'],
        ['Kotak Persetujuan', 'persetujuan.index', 'persetujuan*', $menunggu],
        ['Data Pegawai', 'pegawai.index', 'pegawai*'],
        ['Unit Kerja', 'unit-kerja.index', 'unit-kerja*'],
        ['Jabatan', 'jabatan.index', 'jabatan*'],
        ['Daftar Aset', 'aset.index', 'aset*'],
        ['Kategori Aset', 'kategori-aset.index', 'kategori-aset*'],
        ['Peminjaman Aset', 'peminjaman.index', 'peminjaman*'],
        ['Pemeliharaan Aset', 'pemeliharaan.index', 'pemeliharaan*'],
        ['Riwayat Mutasi', 'mutasi.index', 'mutasi*'],
        ['Pengajuan Cuti', 'cuti.index', 'cuti*'],
        ['Laporan & Analitik', 'laporan.index', 'laporan*'],
    ];
    if ($pengguna?->isSuperadmin()) {
        $menu[] = ['Manajemen Pengguna', 'pengguna.index', 'pengguna*'];
        $menu[] = ['Log Audit', 'audit.index', 'audit*'];
        $menu[] = ['Data Terhapus', 'data-terhapus.index', 'data-terhapus*'];
    }
    $menu[] = ['Profil Saya', 'profil.index', 'profil*'];
@endphp
<div x-data="{ ciut: false, muat: false }" x-on:submit.window="muat = true">
    {{-- Skeleton loading saat berpindah/mengirim --}}
    <div x-show="muat" x-cloak class="fixed inset-0 z-50 bg-white/70 tanpa-cetak">
        <div class="mx-auto mt-24 max-w-3xl space-y-3 px-6">
            <div class="h-6 w-1/3 animate-pulse rounded bg-slate-200"></div>
            <div class="h-4 w-full animate-pulse rounded bg-slate-200"></div>
            <div class="h-4 w-5/6 animate-pulse rounded bg-slate-200"></div>
            <div class="h-40 w-full animate-pulse rounded bg-slate-200"></div>
            <p class="text-center text-sm text-slate-500">Memuat data…</p>
        </div>
    </div>

    {{-- Sidebar --}}
    <aside :class="ciut ? 'w-16' : 'w-60'"
           class="tanpa-cetak fixed inset-y-0 left-0 z-40 flex flex-col bg-[#1e3a5f] text-white transition-all duration-200">
        <div class="border-b border-white/10 px-4 py-4">
            <p x-show="!ciut" class="text-[15px] font-bold leading-tight">SIM Kepegawaian<br>&amp; Aset</p>
            <p x-show="!ciut" class="mt-1 text-[11px] text-teal-300">Instansi Pemerintah · BMN</p>
            <p x-show="ciut" x-cloak class="text-center font-bold">SIM</p>
        </div>
        <nav class="flex-1 space-y-0.5 overflow-y-auto px-2 py-3 text-[13px]">
            @foreach ($menu as $item)
                @php [$label, $rute, $pola] = $item; $angka = $item[3] ?? 0; @endphp
                <a href="{{ route($rute) }}" title="{{ $label }}"
                   class="flex items-center justify-between rounded-md px-3 py-2 {{ request()->routeIs($pola) ? 'bg-teal-700 font-semibold' : 'text-slate-200 hover:bg-white/10' }}">
                    <span x-show="!ciut">{{ $label }}</span>
                    <span x-show="ciut" x-cloak class="mx-auto">{{ mb_substr($label, 0, 1) }}</span>
                    @if ($angka > 0)
                        <span class="ml-2 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-[11px] font-bold">{{ $angka }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="border-t border-white/10 px-4 py-3 text-[12px]">
            <div x-show="!ciut">
                <p class="font-semibold">{{ $pengguna?->name }}</p>
                <p class="text-slate-300">{{ $pengguna?->peran_aplikasi?->value }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button class="w-full rounded-md bg-white/10 px-3 py-1.5 font-medium hover:bg-white/20" x-show="!ciut">Keluar</button>
                <button class="w-full rounded-md bg-white/10 px-1 py-1.5 font-medium hover:bg-white/20" x-show="ciut" x-cloak title="Keluar">⏻</button>
            </form>
        </div>
    </aside>

    <div :class="ciut ? 'pl-16' : 'pl-60'" class="transition-all duration-200">
        {{-- Bilah atas: pencarian global + notifikasi --}}
        <header class="tanpa-cetak sticky top-0 z-30 flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-2.5 sm:px-6">
            <button @click="ciut = !ciut" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-sm text-slate-600 hover:bg-slate-50" title="Ciutkan/bentangkan menu">☰</button>
            <form method="GET" action="{{ route('pencarian') }}" class="flex-1 max-w-xl">
                <input name="q" value="{{ request('q') }}" placeholder="Pencarian global: pegawai, aset, pengajuan…"
                       class="input">
            </form>
            <a href="{{ route('profil.index') }}" class="relative rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">
                Notifikasi
                @if ($notifBelumDibaca > 0)
                    <span class="absolute -right-1.5 -top-1.5 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white">{{ $notifBelumDibaca }}</span>
                @endif
            </a>
            <span class="hidden text-xs text-slate-500 md:block">{{ \App\Support\Format::tanggal(now()) }}</span>
        </header>

        <main class="mx-auto max-w-[1500px] px-4 py-5 sm:px-6">
            {{-- Breadcrumb --}}
            <nav class="tanpa-cetak mb-3 text-xs text-slate-500">
                <a href="{{ route('dashboard') }}" class="hover:text-teal-700">Beranda</a>
                <span class="mx-1">/</span>
                <span class="font-medium text-slate-700">@yield('judul', 'Dashboard')</span>
            </nav>

            @if (session('sukses'))
                <div class="mb-4 rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">{{ session('sukses') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-2.5 text-sm text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $galat)<li>{{ $galat }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @yield('konten')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
