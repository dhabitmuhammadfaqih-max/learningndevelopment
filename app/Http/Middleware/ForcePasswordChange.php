<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang passwordnya masih password awal (= NIK) dipaksa mengganti
 * password dulu: semua halaman dialihkan ke halaman Ganti Password. Hanya
 * halaman ganti password itu sendiri dan logout yang boleh dibuka.
 *
 * Pengecekan (Hash::check) dilakukan SEKALI per sesi per akun - hasilnya
 * disimpan di session ('must_change_password'), jadi tidak membebani tiap
 * request. Dicek di sini (bukan hanya saat login) supaya sesi yang sudah
 * login sebelum fitur ini dipasang pun ikut tertangkap.
 *
 * Tidak berlaku saat HRD "masuk sebagai" akun lain (impersonator_id terisi):
 * HRD tidak boleh mengganti password akun orang lain.
 */
class ForcePasswordChange
{
    /** Role yang wajib mengganti password awalnya. */
    private const ROLES = ['pegawai', 'pejabat'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->hasSession() ? $request->user() : null;

        if (! $user
            || ! in_array($user->role, self::ROLES, true)
            || $request->session()->has('impersonator_id')) {
            return $next($request);
        }

        $session = $request->session();

        if ($session->get('password_checked_for') !== $user->id) {
            $session->put('password_checked_for', $user->id);

            if (filled($user->nik) && Hash::check((string) $user->nik, $user->password)) {
                $session->put('must_change_password', true);
            } else {
                $session->forget('must_change_password');
            }
        }

        if (! $session->get('must_change_password')) {
            return $next($request);
        }

        if ($request->routeIs('account.password.*', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Ganti password terlebih dahulu.'], 403);
        }

        return redirect()->route('account.password.edit');
    }
}
