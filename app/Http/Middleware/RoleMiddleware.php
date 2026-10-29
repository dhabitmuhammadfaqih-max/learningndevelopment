<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!auth::check()) {
            return redirect('/login');
        }

        if (!in_array(auth::user()->role, $roles)) {
            // Saat HRD "masuk sebagai" akun lain, membuka halaman HRD (mis.
            // /hrd/akun dari tab lama / tombol Back) bukan pelanggaran -
            // arahkan saja ke beranda akun yang sedang dimasuki, bukan 403.
            if ($request->hasSession()
                && $request->session()->has('impersonator_id')
                && $request->isMethodSafe()
                && ! $request->expectsJson()) {
                return redirect('/');
            }

            abort(403, 'Anda tidak memiliki akses.');
        }

        return $next($request);
    }
}