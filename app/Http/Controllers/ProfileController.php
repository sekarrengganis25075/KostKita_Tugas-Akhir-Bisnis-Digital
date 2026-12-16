<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', [
            'user'     => $request->user(),
            'campuses' => Campus::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($request->filled('phone')) {
            $request->merge(['phone' => preg_replace('/[\s\-]/', '', (string) $request->input('phone'))]);
        }

        $data = $request->validate([
            'name'       => ['required', 'string', 'min:3', 'max:100'],
            'phone'      => [$user->isOwner() ? 'required' : 'nullable', 'regex:/^(\+?62|0)8[0-9]{8,12}$/'],
            'campus_id'  => ['nullable', 'exists:campuses,id'],
            'budget_max' => ['nullable', 'integer', 'min:100000', 'max:20000000'],
            'bank_name'           => ['nullable', 'string', 'max:40'],
            'bank_account_number' => ['nullable', 'regex:/^[0-9]{6,20}$/'],
            'bank_account_name'   => ['nullable', 'string', 'max:100'],
        ], [
            'bank_account_number.regex' => 'Nomor rekening hanya angka (6–20 digit).',
            'phone.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
        ]);

        if ($user->isOwner()) {
            $user->update([
                'bank_name'           => $data['bank_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'bank_account_name'   => $data['bank_account_name'] ?? null,
            ]);
        }

        $user->update([
            'name'       => $data['name'],
            'phone'      => $data['phone'] ?? null,
            'campus_id'  => $user->isStudent() ? ($data['campus_id'] ?? null) : $user->campus_id,
            'budget_max' => $user->isStudent() ? ($data['budget_max'] ?? null) : $user->budget_max,
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();
        $needsCurrent = $user->password_set;   // akun Google yang baru dibuat belum punya kata sandi lama

        $data = $request->validate([
            'current_password' => $needsCurrent ? ['required', 'current_password'] : ['nullable'],
            'password'         => array_filter(['required', 'confirmed', Password::min(8)->letters()->numbers(), $needsCurrent ? 'different:current_password' : null]),
        ], [
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
        ]);

        $user->update(['password' => $data['password'], 'password_set' => true]);

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }

    /** Hak penghapusan data (UU PDP): pengguna bisa menghapus akun & datanya sendiri. */
    public function destroy(Request $request, ListingService $listings): RedirectResponse
    {
        $user = $request->user();

        abort_if($user->isAdmin(), 403, 'Akun admin tidak bisa dihapus dari halaman ini.');

        $request->validate(['current_password' => $user->password_set ? ['required', 'current_password'] : ['nullable']], [
            'current_password.required' => 'Masukkan kata sandi untuk mengonfirmasi penghapusan akun.',
        ]);

        foreach ($user->listings()->with('photos')->get() as $listing) {
            $listings->deleteAllPhotos($listing);
        }

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Akun dan datamu sudah dihapus.');
    }
}
