<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Masuk sebagai akun ini": HRD membuka aplikasi seperti yang dilihat
 * pegawai/pejabat TANPA perlu tahu password mereka.
 *
 * - start() : HRD saja (route 'admin.account.impersonate', grup role:hrd).
 * - leave() : kembali ke akun HRD (route 'impersonate.leave'). Sengaja di
 *   luar grup role:hrd karena saat itu yang login adalah akun yang dimasuki.
 *
 * Batasan: tidak bisa masuk ke akun HRD (termasuk diri sendiri), hanya
 * pegawai & pejabat. Mode lihat saja - lihat BlockWhileImpersonating &
 * config/impersonate.php. Setiap mulai/selesai tercatat di Audit Log, dan
 * AuditLogger::write() menandai aksi lain selama sesi ini "oleh HRD ...".
 */
class ImpersonationController extends Controller
{
    public function start(Request $request, $id)
    {
        $hrd = $request->user();

        abort_if($request->session()->has('impersonator_id'), 403);

        $target = User::findOrFail($id);

        if ($target->id === $hrd->id) {
            return back()->with('error', 'Kamu sudah login di akun ini.');
        }

        if (! in_array($target->role, ['pegawai', 'pejabat'], true)) {
            return back()->with('error', 'Hanya akun pegawai dan pejabat yang bisa dimasuki. Akun HRD tidak bisa.');
        }

        // Dicatat SEBELUM pindah akun, supaya pelakunya HRD (bukan akun yang dimasuki).
        AuditLogger::log(
            AuditLog::EVENT_LOGIN,
            'HRD ' . $hrd->name . ' masuk sebagai akun ' . $target->name,
            [
                'actor'   => $hrd,
                'subject' => $target,
                'meta'    => ['impersonate' => 'mulai', 'readonly' => (bool) config('impersonate.readonly', true)],
            ]
        );

        // Login event bawaan (AuditAuthSubscriber) akan mencatat "Berhasil
        // login" atas nama akun yang dimasuki - menyesatkan, jadi dimatikan
        // untuk pemanggilan ini; catatan di atas sudah mewakili.
        AuditLogger::withoutAuditing(fn () => Auth::login($target));

        $request->session()->put('impersonator_id', $hrd->id);

        return redirect()->route(match ($target->role) {
            'pejabat' => 'official.dashboard',
            default   => 'employee.dashboard',
        });
    }

    public function leave(Request $request)
    {
        $hrdId = $request->session()->get('impersonator_id');

        abort_unless($hrdId, 404);

        $target = $request->user();
        $hrd = User::where('id', $hrdId)->where('role', 'hrd')->first();

        $request->session()->forget('impersonator_id');

        if (! $hrd) {
            // Akun HRD-nya sudah tidak ada/berubah role: amankan dengan logout penuh.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login');
        }

        AuditLogger::log(
            AuditLog::EVENT_LOGOUT,
            'HRD ' . $hrd->name . ' keluar dari akun ' . ($target?->name ?? '-'),
            [
                'actor'   => $hrd,
                'subject' => $target,
                'meta'    => ['impersonate' => 'selesai'],
            ]
        );

        AuditLogger::withoutAuditing(fn () => Auth::login($hrd));

        return redirect()
            ->route('admin.accounts')
            ->with('success', 'Kamu kembali ke akun HRD.');
    }
}
