<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegistration(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'tenant',
            'is_active' => false,
            'registration_status' => User::REGISTRATION_PENDING,
        ]);

        return redirect()->route('login')->with(
            'success',
            'Pendaftaran berhasil. Akun Anda menunggu verifikasi Warden. Silakan masuk setelah disetujui.',
        );
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $key = Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        RateLimiter::clear($key);

        $user = $request->user();

        if ($user->role === 'tenant' && $user->registration_status === User::REGISTRATION_PENDING) {
            Auth::logout();
            $request->session()->regenerate();
            throw ValidationException::withMessages([
                'email' => 'Pendaftaran Anda sedang menunggu verifikasi Warden. Silakan masuk setelah disetujui.',
            ]);
        }

        if ($user->role === 'tenant' && ($user->registration_status !== User::REGISTRATION_APPROVED || ! $user->is_active)) {
            Auth::logout();
            $request->session()->regenerate();
            throw ValidationException::withMessages([
                'email' => 'Akun penghuni belum disetujui atau sedang tidak aktif. Silakan hubungi Warden.',
            ]);
        }

        if (! in_array($user->role, ['owner', 'warden', 'tenant'], true)) {
            Auth::logout();
            $request->session()->regenerate();
            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak diizinkan untuk masuk.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function googleRedirect(Request $request): RedirectResponse
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret'), 503, 'Login Google belum dikonfigurasi.');
        $intent = $request->query('intent', 'login');
        abort_unless(in_array($intent, ['login', 'register'], true), 404);
        $request->session()->put('google_auth_intent', $intent);

        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        $intent = $request->session()->pull('google_auth_intent', 'login');

        if ($request->filled('error')) {
            $message = $request->input('error') === 'access_denied'
                ? 'Proses Google dibatalkan. Silakan coba lagi jika ingin melanjutkan.'
                : 'Google tidak dapat menyelesaikan proses ini. Silakan coba lagi.';

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()->route('login')->withErrors([
                'email' => 'Sesi Google sudah kedaluwarsa atau berubah. Buka kembali halaman login pada host yang sama dengan APP_URL, lalu coba lagi di tab yang sama.',
            ]);
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();
        $emailIsVerified = $googleUser->user['verified_email'] ?? $googleUser->user['email_verified'] ?? false;

        if (! $email || ! $googleId || ! $emailIsVerified) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google tidak memberikan identitas akun dan email terverifikasi. Pilih akun Google yang aktif dan coba lagi.',
            ]);
        }

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first();

        if (! $user && $intent === 'register') {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $googleUser->getName() ?: Str::before($email, '@'),
                    'password' => Str::password(48),
                    'role' => 'tenant',
                    'google_id' => $googleId,
                    'is_active' => false,
                    'registration_status' => User::REGISTRATION_PENDING,
                ],
            );
        }

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Google ini belum terdaftar. Pilih Daftar dengan Google terlebih dahulu.',
            ]);
        }

        if ($user->role !== 'tenant') {
            return redirect()->route('login')->withErrors([
                'email' => 'Email ini digunakan akun pengelola. Silakan masuk dengan email dan kata sandi pengelola.',
            ]);
        }

        if ($user->registration_status === User::REGISTRATION_PENDING) {
            return redirect()->route('login')->with('success', 'Pendaftaran tercatat. Akun menunggu Pak Prayit melengkapi nomor WhatsApp dan memilih kamar.');
        }

        if (! $user->is_active) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun penghuni ini sedang tidak aktif. Silakan hubungi Pak Prayit.',
            ]);
        }

        if (! $user->google_id) {
            $user->update(['google_id' => $googleId]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
