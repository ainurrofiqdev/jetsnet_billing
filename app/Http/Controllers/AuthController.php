<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $candidate = User::query()->where($loginField, $credentials['login'])->first();

        if ($candidate && $candidate->status !== 'Aktif') {
            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Akun Anda berstatus nonaktif. Silakan hubungi Admin.']);
        }

        $remember = $request->boolean('remember');

        if (! Auth::attempt([$loginField => $credentials['login'], 'password' => $credentials['password']], $remember)) {
            return back()
                ->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Username/email atau password yang Anda masukkan salah.']);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();

        AuditLog::query()->create([
            'user_id' => $user->id,
            'module' => 'auth',
            'action' => 'login',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'new_values' => ['roles' => $user->roles()->pluck('name')->all()],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        $defaultRedirect = ($user->hasRole('pelanggan') && $user->roles()->count() === 1)
            ? route('portal.index')
            : route('dashboard.index');

        return redirect()->intended($defaultRedirect);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            AuditLog::query()->create([
                'user_id' => $user->id,
                'module' => 'auth',
                'action' => 'logout',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }
}
