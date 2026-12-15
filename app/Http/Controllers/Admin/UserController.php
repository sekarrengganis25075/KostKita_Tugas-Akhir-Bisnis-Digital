<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $role = $request->query('role');

        $users = User::query()
            ->when(in_array($role, ['student', 'owner', 'admin'], true), fn ($x) => $x->where('role', $role))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', \App\Support\Format::likeOp(), "%$q%")->orWhere('email', \App\Support\Format::likeOp(), "%$q%")))
            ->latest()->paginate(12)->withQueryString();

        return view('admin.users', ['users' => $users, 'q' => $q, 'role' => $role]);
    }

    public function toggleSuspend(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id || $user->isAdmin()) {
            return back()->with('error', 'Akun admin tidak bisa ditangguhkan.');
        }

        $user->update(['is_suspended' => ! $user->is_suspended]);

        return back()->with('success', $user->is_suspended ? "{$user->name} ditangguhkan." : "{$user->name} diaktifkan kembali.");
    }
}
