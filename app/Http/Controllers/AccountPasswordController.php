<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Ganti password akun sendiri - untuk SEMUA role (pegawai/pejabat/hrd).
 *
 * Password awal akun pegawai = NIK (lihat HrdController & UserSeeder), jadi
 * halaman ini melarang password baru yang sama dengan NIK.
 */
class AccountPasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
            'password.confirmed'                => 'Konfirmasi password baru tidak cocok.',
            'password.different'                => 'Password baru harus berbeda dari password saat ini.',
        ]);

        // Jangan boleh kembali memakai NIK sebagai password.
        if (filled($user->nik) && hash_equals((string) $user->nik, $validated['password'])) {
            return back()->withErrors(['password' => 'Password baru tidak boleh sama dengan NIK.']);
        }

        $user->update(['password' => Hash::make($validated['password'])]);

        $wajibGanti = $request->session()->pull('must_change_password', false);

        AuditLogger::log(AuditLog::EVENT_UPDATED, 'Mengganti password akun sendiri', [
            'subject' => $user,
        ]);

        if ($wajibGanti) {
            return redirect('/')->with('success', 'Password berhasil diganti. Selamat datang!');
        }

        return redirect()->route('account.password.edit')
            ->with('success', 'Password berhasil diganti.');
    }
}
