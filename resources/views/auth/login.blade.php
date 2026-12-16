<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — SIM Kepegawaian &amp; Aset</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-900 px-4">
<div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
    <h1 class="text-2xl font-bold text-slate-900">SIM Kepegawaian &amp; Aset</h1>
    <p class="mt-1 text-sm text-slate-500">Masuk dengan akun yang diberikan administrator.</p>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-semibold">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-slate-900 focus:outline-none">
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-semibold">Kata sandi</label>
            <input type="password" id="password" name="password" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-slate-900 focus:outline-none">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="rounded"> Ingat saya
        </label>
        <button class="w-full rounded-lg bg-slate-900 px-4 py-2.5 font-semibold text-white hover:bg-slate-700">
            Masuk</button>
    </form>

    <div class="mt-6 rounded-lg bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-500">
        <p class="font-semibold text-slate-700">Akun demo (hasil seeder):</p>
        <p>admin@sim.test · hrd@sim.test · manajer@sim.test · pegawai@sim.test<br>
           kata sandi semua akun demo: <code>password</code></p>
    </div>
</div>
</body>
</html>
