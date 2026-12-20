<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use LogsActivity;

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:30',
            'password' => 'required|string',
        ]);
        $remember = $request->boolean('remember');
        // Trim spasi saja, cocok persis huruf besar-kecil (tidak di-strtolower).
        $username = trim($validated['username']);
        $ip = $request->ip();

        $keyUser = 'login:'.Str::lower($username).'|'.$ip;
        $keyIp = 'login-ip:'.$ip;

        if (RateLimiter::tooManyAttempts($keyUser, 5) || RateLimiter::tooManyAttempts($keyIp, 20)) {
            $wait = max(RateLimiter::availableIn($keyUser), RateLimiter::availableIn($keyIp));
            throw ValidationException::withMessages([
                'username' => 'Terlalu sering mencoba. Coba lagi dalam '.max(1, (int) ceil($wait / 60)).' menit.',
            ])->status(429);
        }

        // Cari persis (SQLite = sudah case-sensitive; MySQL memakai collation utf8mb4_bin).
        $user = User::with('role.permissions')->where('username', $username)->first();

        // Password per PENGGUNA (kolom users.password), bukan lagi per level.
        $ok = $user && $user->isActive() && $user->password && Hash::check($validated['password'], $user->password);

        if (! $ok) {
            // Hash dummy valid-bcrypt agar waktu respons tidak membocorkan keberadaan username.
            Hash::check($validated['password'], '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
            RateLimiter::hit($keyUser, 60);
            RateLimiter::hit($keyIp, 60);
            $this->logActivity('login.failed');
            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        RateLimiter::clear($keyUser);
        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => Hash::make($validated['password'])])->save();
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put([
            'display_name' => $user->name,
            'access_level' => $user->role->name ?? '',
        ]);
        $user->forceFill(['last_login_at' => now()])->save();
        $this->logActivity('login');

        return redirect()->intended(route('dashboard.index'));
    }

    public function logout(Request $request)
    {
        $this->logActivity('logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
