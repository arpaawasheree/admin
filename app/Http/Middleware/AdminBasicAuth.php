<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

// Proteksi halaman admin lama memakai HTTP Basic Auth.
// Kredensial dibaca lewat config('admin.user'/'admin.pass') agar aman setelah config:cache.
class AdminBasicAuth
{
    public function handle(Request $request, Closure $next)
    {
        $key = 'basic-auth:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return response('Terlalu sering. Coba lagi nanti.', 429);
        }

        $user = (string) config('admin.user', 'admin');
        $pass = (string) config('admin.pass', '');

        $okUser = hash_equals($user, (string) $request->getUser());
        $okPass = $pass !== '' && hash_equals($pass, (string) $request->getPassword());

        if (! $okUser || ! $okPass) {
            RateLimiter::hit($key, 60);

            return response('Area admin.', 401, ['WWW-Authenticate' => 'Basic realm="Admin Administrator Smaga"']);
        }

        RateLimiter::clear($key);

        return $next($request);
    }
}
