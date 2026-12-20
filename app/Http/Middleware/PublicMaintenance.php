<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        $isEnabled = Setting::query()
            ->where('key', 'public_maintenance_enabled')
            ->value('value') === '1';

        if ($isEnabled) {
            return response()
                ->view('errors.503', [], 503)
                ->header('Retry-After', '60');
        }

        return $next($request);
    }
}
