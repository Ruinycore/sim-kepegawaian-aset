<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — SIM Kepegawaian &amp; Aset</title>
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#1e3a5f] font-sans px-4">
<div class="w-full max-w-md rounded-xl bg-white p-8 shadow-xl">
    <div class="mb-6 text-center">
        <p class="text-xs font-semibold uppercase tracking-widest text-teal-700">Instansi Pemerintah</p>
        <h1 class="mt-1 text-xl font-bold text-[#1e3a5f]">SIM Kepegawaian &amp; Aset</h1>
        <p class="mt-1 text-sm text-slate-500">Sistem Informasi Manajemen Kepegawaian dan Barang Milik Negara</p>
    </div>
    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-300 bg-red-50 px-4 py-2.5 text-sm text-red-800">
            @foreach ($errors->all() as $galat)<p>{{ $galat }}</p>@endforeach
        </div>
    @endif
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="email">Alamat Email</label>
            <input id="email" name="email" type="email" required autofocus value="{{ old('email') }}" class="input">
        </div>
        <div>
            <label class="label" for="password">Kata Sandi</label>
            <input id="password" name="password" type="password" required class="input">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya
        </label>
        <button class="btn-aksen w-full justify-center py-2">Masuk</button>
    </form>
    @if (config('app.debug'))
    {{-- Hanya tampil saat pengembangan lokal; disembunyikan saat online. --}}
    <div class="mt-6 rounded-md bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600">
        <p class="font-semibold">Akun contoh (kata sandi: password)</p>
        <p>superadmin@sim.test · admin.kepegawaian@sim.test · admin.aset@sim.test<br>
           pimpinan@sim.test · operator@sim.test · pegawai@sim.test</p>
    </div>
    @endif
</div>
</body>
</html>
