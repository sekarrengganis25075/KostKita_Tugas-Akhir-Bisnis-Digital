<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control (mahasiswa / pemilik / admin).
 * Pemakaian di route: ->middleware('role:owner') atau 'role:owner,admin'
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        abort_unless(in_array($user->role, $roles, true), 403, 'Halaman ini tidak tersedia untuk peran akun kamu.');

        return $next($request);
    }
}
