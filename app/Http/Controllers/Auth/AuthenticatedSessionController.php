<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
{
    $request->authenticate();

    $request->session()->regenerate();

    $user = Auth::user();

    // Pegawai/pejabat yang passwordnya masih NIK (password awal) wajib menggantinya
    // dulu sebelum memakai aplikasi - ditegakkan oleh ForcePasswordChange.
    if (in_array($user->role, ['pegawai', 'pejabat'], true)
        && filled($user->nik)
        && Hash::check((string) $user->nik, $user->password)) {
        $request->session()->put('must_change_password', true);
        $request->session()->put('password_checked_for', $user->id);

        return redirect()->route('account.password.edit');
    }

    if ($user->role === 'hrd') {
        return redirect()->route('admin.dashboard');
    }

    if ($user->role === 'pejabat') {
        return redirect()->route('official.dashboard');
    }

    return redirect()->route('employee.dashboard');
}

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}