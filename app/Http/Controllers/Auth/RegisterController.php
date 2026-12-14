<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create(Request $request)
    {
        return view('auth.register', [
            'campuses' => Campus::orderBy('name')->get(),
            'role'     => $request->query('role') === 'owner' ? 'owner' : 'student',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('phone')) {
            $request->merge(['phone' => preg_replace('/[\s\-]/', '', (string) $request->input('phone'))]);
        }

        $data = $request->validate([
            'role'      => ['required', 'in:student,owner'],
            'name'      => ['required', 'string', 'min:3', 'max:100'],
            'email'     => ['required', 'email:rfc', 'max:150', 'unique:users,email'],
            'phone'     => ['required_if:role,owner', 'nullable', 'regex:/^(\+?62|0)8[0-9]{8,12}$/'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'password'  => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'privacy'   => ['accepted'],
        ], [
            'phone.regex'       => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'phone.required_if' => 'Nomor WhatsApp wajib diisi untuk pemilik kost agar mahasiswa bisa menghubungi.',
            'privacy.accepted'  => 'Kamu perlu menyetujui Kebijakan Privasi untuk membuat akun.',
        ]);

        $user = User::create([
            'name'                 => $data['name'],
            'email'                => strtolower($data['email']),
            'password'             => $data['password'],
            'role'                 => $data['role'],
            'phone'                => $data['phone'] ?? null,
            'campus_id'            => $data['role'] === 'student' ? ($data['campus_id'] ?? null) : null,
            'privacy_consented_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect(LoginController::homeFor($user))
            ->with('success', $user->isOwner()
                ? 'Akun pemilik dibuat! Mulai dengan menambahkan listing kost pertamamu.'
                : 'Akun berhasil dibuat. Yuk mulai cari kost impianmu!');
    }
}
