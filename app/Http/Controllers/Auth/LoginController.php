<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SecurityEvent;
use App\Modules\Security\Captcha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login', ['captcha' => Captcha::enabled()]);
    }

    /** Gambar captcha. Setiap permintaan membuat kode baru (tombol "Ganti kode"). */
    public function captcha(Captcha $captcha): Response
    {
        abort_unless(Captcha::enabled(), 404);

        return response($captcha->png($captcha->generate()), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function store(Request $request, Captcha $captcha): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'captcha' => Captcha::enabled() ? ['required', 'string', 'max:10'] : ['nullable'],
        ], ['captcha.required' => 'Tulis kode captcha yang tampil di gambar.']);
        unset($credentials['captcha']);

        $credentials['email'] = Str::lower(trim($credentials['email']));
        $key = $credentials['email'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            SecurityEvent::record(SecurityEvent::LOCKED_OUT, $request, $credentials['email']);
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        // Captcha dicek lebih dulu: kode salah juga dihitung sebagai percobaan gagal.
        if (Captcha::enabled() && ! $captcha->check($request->input('captcha'))) {
            RateLimiter::hit($key, 60);
            SecurityEvent::record(SecurityEvent::CAPTCHA_FAILED, $request, $credentials['email']);

            throw ValidationException::withMessages([
                'captcha' => 'Kode captcha salah atau sudah kedaluwarsa. Silakan tulis kode yang baru.',
            ]);
        }

        if (! Auth::attempt([...$credentials, 'status' => 'active'], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            SecurityEvent::record(SecurityEvent::LOGIN_FAILED, $request, $credentials['email']);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        ActivityLog::record('login');
        SecurityEvent::record(SecurityEvent::LOGIN_SUCCESS, $request, $credentials['email']);

        return redirect()->intended(route('studio.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        ActivityLog::record('logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
