<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** FR-11: login pemilik/pengelola. Tidak ada registrasi dan tidak ada akun pelanggan. */
class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $kunci = Str::lower($request->string('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);
            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', ['seconds' => $detik, 'minutes' => ceil($detik / 60)]),
            ]);
        }

        $berhasil = Auth::attempt([
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'role' => User::ROLE_PEMILIK,
        ], $request->boolean('ingat'));

        if (! $berhasil) {
            RateLimiter::hit($kunci);
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
