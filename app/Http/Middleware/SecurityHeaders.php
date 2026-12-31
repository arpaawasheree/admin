<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    private const CONTENT_SECURITY_POLICY = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' https://fonts.googleapis.com https://cdn.jsdelivr.net; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; connect-src 'self' https://cdn.jsdelivr.net; media-src 'self' blob:; frame-src 'self'";

    private const MISCELLANEOUS_CONTENT_POLICY = "sandbox allow-scripts allow-forms allow-popups allow-modals allow-downloads; default-src 'self' data: blob:; base-uri 'none'; object-src 'none'; form-action 'self'; frame-ancestors 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self'; font-src 'self' data:";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $isMiscContent = $request->routeIs('dashboard.miscellaneous.content');
        $isMiscFile = $isMiscContent || $request->routeIs('dashboard.miscellaneous.download');
        $response->headers->set(
            'Referrer-Policy',
            $isMiscFile ? 'no-referrer' : 'strict-origin-when-cross-origin'
        );
        $response->headers->set('Permissions-Policy', 'accelerometer=(), autoplay=(), camera=(), display-capture=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()');
        if ($isMiscContent) {
            $response->headers->set('Content-Security-Policy', self::MISCELLANEOUS_CONTENT_POLICY);
            $response->headers->remove('Content-Security-Policy-Report-Only');
        } else {
            $policy = $request->routeIs('dashboard.miscellaneous.index')
                ? str_replace("frame-src 'self'", "frame-src 'self' https:", self::CONTENT_SECURITY_POLICY)
                : self::CONTENT_SECURITY_POLICY;
            $cspHeader = config('security.csp_enforce')
                ? 'Content-Security-Policy'
                : 'Content-Security-Policy-Report-Only';
            $response->headers->set($cspHeader, $policy);
            if ($cspHeader === 'Content-Security-Policy') {
                $response->headers->remove('Content-Security-Policy-Report-Only');
            } else {
                $response->headers->remove('Content-Security-Policy');
            }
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
