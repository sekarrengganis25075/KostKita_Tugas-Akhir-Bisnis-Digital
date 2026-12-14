<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Rate limiting: maksimal 5 percobaan gagal per email+IP per menit (Tabel 3.4 proposal)
        $key = Str::lower($data['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        RateLimiter::clear($key);

        /** @var User $user */
        $user = Auth::user();

        if ($user->is_suspended) {
            Auth::logout();
            $request->session()->invalidate();

            throw ValidationException::withMessages(['email' => 'Akun kamu sedang ditangguhkan. Hubungi admin KostKita untuk bantuan.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(self::homeFor($user))->with('success', 'Selamat datang kembali, ' . strtok($user->name, ' ') . '!');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Kamu sudah keluar. Sampai jumpa!');
    }

    public static function homeFor(User $user): string
    {
        return match ($user->role) {
            'admin' => route('admin.dashboard'),
            'owner' => route('owner.dashboard'),
            default => route('home'),
        };
    }
}
