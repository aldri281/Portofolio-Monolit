<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function showLogin()
    {
        return Inertia::render('admin/login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $accountKey = 'login-attempt:' . Str::transliterate(Str::lower($credentials['email']) . '|' . $request->ip());
        $ipKey = 'login-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($accountKey, 5) || RateLimiter::tooManyAttempts($ipKey, 15)) {
            $seconds = max(
                RateLimiter::availableIn($accountKey),
                RateLimiter::availableIn($ipKey)
            );

            return Inertia::render('admin/login', [
                'errors' => ['email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."],
            ])->toResponse($request)->setStatusCode(429);
        }

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($accountKey);
            $request->session()->regenerate();
            session()->save();
            return redirect()->intended('/admin/projects');
        }

        RateLimiter::hit($accountKey, 60);
        RateLimiter::hit($ipKey, 60);

        // Render ulang halaman login dengan error langsung via Inertia props
        // Tidak bergantung pada session flash yang rentan di Vercel serverless
        return Inertia::render('admin/login', [
            'errors' => ['email' => 'Email atau password salah.'],
        ])->toResponse($request)->setStatusCode(422);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/admin/login');
    }
}
