<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    private const CONTENT_SECURITY_POLICY = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' https://fonts.googleapis.com https://cdn.jsdelivr.net; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; connect-src 'self' https://cdn.jsdelivr.net; media-src 'self' blob:; frame-src 'self'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'accelerometer=(), autoplay=(), camera=(), display-capture=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()');
        $cspHeader = config('security.csp_enforce')
            ? 'Content-Security-Policy'
            : 'Content-Security-Policy-Report-Only';
        $response->headers->set($cspHeader, self::CONTENT_SECURITY_POLICY);
        if ($cspHeader === 'Content-Security-Policy') {
            $response->headers->remove('Content-Security-Policy-Report-Only');
        } else {
            $response->headers->remove('Content-Security-Policy');
        }

        if ($request->isSecure() && config('security.hsts.enabled')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age='.(int) config('security.hsts.max_age', 31_536_000)
            );
        }

        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
