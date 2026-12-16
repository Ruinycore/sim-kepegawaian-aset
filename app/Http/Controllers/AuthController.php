<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Autentikasi manual: rate limit, akun nonaktif ditolak, tanpa registrasi publik. */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $kredensial = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $kunci = Str::lower($kredensial['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.']);
        }
        if (! Auth::attempt($kredensial, $request->boolean('remember'))) {
            RateLimiter::hit($kunci, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        if (! $request->user()->akun_aktif) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun Anda nonaktif. Hubungi Superadmin.']);
        }
        RateLimiter::clear($kunci);
        $request->session()->regenerate();
        $request->user()->forceFill(['terakhir_akses_at' => now()])->saveQuietly();
        AuditLog::catat('Masuk', 'User', $request->user()->id, $request->user()->name);

        return redirect()->intended('/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLog::catat('Keluar', 'User', $request->user()?->id, $request->user()?->name);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
