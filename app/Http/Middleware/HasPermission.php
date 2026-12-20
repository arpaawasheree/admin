<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Contoh: ->middleware(HasPermission::class.':members.manage')
class HasPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Tidak punya izin.'], 403);
            }

            return response()->view('errors.403', [], 403);
        }

        return $next($request);
    }
}
