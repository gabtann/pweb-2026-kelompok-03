<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Maksimal percobaan login yang gagal.
     */
    private const MAX_LOGIN_ATTEMPTS = 5;

    /**
     * Durasi pembatasan login dalam detik.
     */
    private const LOGIN_DECAY_SECONDS = 60;

    /**
     * Menampilkan halaman registrasi.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Mendaftarkan akun peserta baru.
     */
    public function register(Request $request): RedirectResponse
    {
        // Normalisasi email sebelum validasi.
        $request->merge([
            'email' => strtolower(trim($request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'nama_lengkap' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'no_telepon' => [
                'required',
                'string',
                'max:20',
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ]);

        // Membuat akun peserta.
        $user = new User([
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'no_telepon' => $validated['no_telepon'],
            'password' => $validated['password'],
        ]);

        // Role ditentukan server, bukan pengguna.
        $user->role = 'peserta';
        $user->save();

        Auth::login($user);

        // Regenerasi session setelah registrasi.
        $request->session()->regenerate();

        return redirect('/dashboard');
    }

    /**
     * Menampilkan halaman login.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Memproses autentikasi pengguna.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
            ],
            'password' => [
                'required',
                'string',
            ],
        ]);

        // Normalisasi email.
        $email = strtolower(trim($credentials['email']));
        $credentials['email'] = $email;

        // Rate limit berdasarkan email dan IP.
        $key = 'login:' . hash(
            'sha256',
            $email . '|' . $request->ip()
        );

        // Periksa batas percobaan login.
        if (RateLimiter::tooManyAttempts(
            $key,
            self::MAX_LOGIN_ATTEMPTS
        )) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors([
                    'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
                ])
                ->onlyInput('email');
        }

        // Verifikasi kredensial.
        if (! Auth::attempt(
            $credentials,
            $request->boolean('remember')
        )) {
            RateLimiter::hit(
                $key,
                self::LOGIN_DECAY_SECONDS
            );

            return back()
                ->withErrors([
                    'email' => 'Email atau password salah.',
                ])
                ->onlyInput('email');
        }

        // Regenerasi session setelah login berhasil.
        $request->session()->regenerate();

        // Hapus penghitung percobaan login yang gagal.
        RateLimiter::clear($key);

        return redirect('/dashboard');
    }

    /**
     * Mengakhiri sesi autentikasi pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
