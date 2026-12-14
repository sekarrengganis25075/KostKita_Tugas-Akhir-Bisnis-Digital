<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Masuk / daftar dengan Google (OAuth 2.0 authorization-code flow).
 * Ditulis langsung dengan HTTP client Laravel, jadi tidak butuh paket tambahan (Socialite).
 * Keamanan: parameter `state` acak (anti-CSRF), email wajib terverifikasi oleh Google.
 */
class GoogleController extends Controller
{
    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('oauth.callback');
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('login')->with('error', 'Login dengan Google belum diaktifkan di server ini. Silakan masuk dengan email dan kata sandi.');
        }

        $state = Str::random(40);
        $request->session()->put('oauth.state', $state);
        $request->session()->put('oauth.role', $request->query('role') === 'owner' ? 'owner' : 'student');

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => $this->redirectUri(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expected = (string) $request->session()->pull('oauth.state', '');
        $role = $request->session()->pull('oauth.role', 'student');

        if ($request->filled('error')) {
            return redirect()->route('login')->with('error', 'Login dengan Google dibatalkan.');
        }

        if ($expected === '' || ! hash_equals($expected, (string) $request->query('state')) || ! $request->filled('code')) {
            return redirect()->route('login')->with('error', 'Sesi login Google tidak valid atau sudah kedaluwarsa. Coba lagi.');
        }

        try {
            $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code'          => $request->query('code'),
                'client_id'     => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri'  => $this->redirectUri(),
                'grant_type'    => 'authorization_code',
            ]);
            $profile = $token->successful()
                ? Http::withToken($token->json('access_token'))->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo')
                : null;
        } catch (Throwable $e) {
            report($e);
            $profile = null;
        }

        if (! $profile || ! $profile->successful() || ! $profile->json('sub') || ! $profile->json('email')) {
            return redirect()->route('login')->with('error', 'Tidak bisa menghubungi Google saat ini. Coba lagi sebentar lagi.');
        }

        if (! $profile->json('email_verified')) {
            return redirect()->route('login')->with('error', 'Email Google kamu belum terverifikasi.');
        }

        $gid = (string) $profile->json('sub');
        $email = strtolower((string) $profile->json('email'));

        $user = User::where('google_id', $gid)->first() ?? User::where('email', $email)->first();
        $isNew = ! $user;

        if ($user) {
            $user->forceFill([
                'google_id'         => $gid,
                'avatar'            => $user->avatar ?: $profile->json('picture'),
                'email_verified_at' => $user->email_verified_at ?: now(),
            ])->save();
        } else {
            $user = User::create([
                'name'                 => Str::limit((string) ($profile->json('name') ?: Str::before($email, '@')), 100, ''),
                'email'                => $email,
                'password'             => Str::random(40),   // acak; pemilik akun bisa membuat sandi sendiri di halaman profil
                'password_set'         => false,
                'role'                 => $role === 'owner' ? 'owner' : 'student',
                'google_id'            => $gid,
                'avatar'               => $profile->json('picture'),
                'email_verified_at'    => now(),
                'privacy_consented_at' => now(),
            ]);
        }

        if ($user->is_suspended) {
            return redirect()->route('login')->with('error', 'Akun kamu sedang ditangguhkan. Hubungi admin KostKita untuk bantuan.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($isNew && $user->isOwner()) {
            return redirect()->route('profile.edit')->with('success', 'Akun pemilik dibuat. Lengkapi nomor WhatsApp dulu agar mahasiswa bisa menghubungimu.');
        }

        return redirect()->intended(LoginController::homeFor($user))
            ->with('success', ($isNew ? 'Akun berhasil dibuat. Selamat datang, ' : 'Selamat datang kembali, ') . strtok($user->name, ' ') . '!');
    }
}
