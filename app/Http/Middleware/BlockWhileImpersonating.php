<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Selama HRD "masuk sebagai" akun lain (session 'impersonator_id' terisi):
 *
 * - Mode lihat saja (config impersonate.readonly = true, default): semua
 *   request yang mengubah data (POST/PUT/PATCH/DELETE) ditolak.
 * - Mode ubah data (readonly = false): aksi biasa diizinkan, KECUALI yang
 *   selalu berbahaya dilakukan atas nama orang lain: mengganti tanda tangan
 *   akun (account-signature.*) dan mendaftarkan perangkat notifikasi
 *   (fcm.*, kalau tidak, browser HRD jadi penerima push akun itu). Aksi yang
 *   membubuhkan tanda tangan dihentikan di AccountSignature::copyFor().
 *
 * Hanya request aman (GET/HEAD/OPTIONS) yang selalu lolos, ditambah tombol
 * "Kembali ke akun HRD" dan logout.
 *
 * Lihat ImpersonationController & config/impersonate.php.
 */
class BlockWhileImpersonating
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! $request->session()->has('impersonator_id')) {
            return $next($request);
        }

        if ($request->isMethodSafe() || $request->routeIs('impersonate.leave', 'logout')) {
            return $next($request);
        }

        $readonly = (bool) config('impersonate.readonly', true);
        $alwaysBlocked = $request->routeIs('account-signature.*', 'account.password.*', 'fcm.*');

        if (! $readonly && ! $alwaysBlocked) {
            return $next($request);
        }

        $message = $readonly
            ? 'Mode lihat saja: aksi ini dinonaktifkan selama kamu masuk sebagai akun lain. '
                . 'Klik "Kembali ke akun HRD" untuk melakukannya dari akunmu sendiri.'
            : 'Aksi ini tidak diizinkan saat masuk sebagai akun lain: tanda tangan dan perangkat notifikasi tetap milik pemilik akun.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return back()->with('impersonate_blocked', $message);
    }
}
