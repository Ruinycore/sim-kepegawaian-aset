<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIM Kepegawaian &amp; Aset</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside class="hidden w-64 shrink-0 bg-slate-900 text-slate-200 md:flex md:flex-col">
        <div class="border-b border-slate-700 px-6 py-5">
            <p class="text-lg font-bold leading-tight text-white">SIM Kepegawaian<br>&amp; Aset</p>
            <p class="mt-1 text-xs text-slate-400">Laravel {{ app()->version() }} · MySQL</p>
        </div>
        <nav class="flex-1 space-y-1 px-3 py-4 text-sm font-medium">
            <a href="{{ route('dashboard') }}"
               class="block rounded-lg px-3 py-2 {{ request()->routeIs('dashboard') ? 'bg-slate-700 text-white' : 'hover:bg-slate-800' }}">
                Dashboard</a>
            @can('viewAny', App\Models\Pegawai::class)
                <a href="{{ route('pegawai.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('pegawai.*') ? 'bg-slate-700 text-white' : 'hover:bg-slate-800' }}">
                    Data Pegawai</a>
            @endcan
            <a href="{{ route('aset.index') }}"
               class="block rounded-lg px-3 py-2 {{ request()->routeIs('aset.*') ? 'bg-slate-700 text-white' : 'hover:bg-slate-800' }}">
                Data Aset</a>
            @can('viewAny', App\Models\PeminjamanAset::class)
                <a href="{{ route('peminjaman.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('peminjaman.*') ? 'bg-slate-700 text-white' : 'hover:bg-slate-800' }}">
                    Peminjaman Aset</a>
            @endcan
            @can('lihat-audit-log')
                <a href="{{ route('audit.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('audit.*') ? 'bg-slate-700 text-white' : 'hover:bg-slate-800' }}">
                    Audit Log</a>
            @endcan
        </nav>
        <div class="border-t border-slate-700 px-6 py-4 text-sm">
            <p class="font-semibold text-white">{{ auth()->user()->name }}</p>
            <p class="text-xs text-slate-400">{{ auth()->user()->role->label() }} · {{ auth()->user()->email }}</p>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="w-full rounded-lg bg-slate-700 px-3 py-2 font-semibold text-white hover:bg-slate-600">
                    Keluar</button>
            </form>
        </div>
    </aside>

    {{-- Konten --}}
    <main class="min-w-0 flex-1 px-4 py-6 sm:px-8">
        @if (session('sukses'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('sukses') }}</div>
        @endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
