<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers for every response (pages, API, admin, files).
 *
 * - Framing only by the site itself: the admin Fahrzeugschein viewer shows
 *   PDFs in a same-origin iframe, so SAMEORIGIN / frame-ancestors 'self'.
 *   A CSP a controller already set (e.g. that viewer's sandbox policy) is
 *   kept and only gets frame-ancestors added.
 * - HSTS only on HTTPS requests (local http stays usable).
 * - No X-Powered-By (PHP version).
 */
final class SecurityHeaders
{
    private const HSTS = 'max-age=31536000';

    private const PERMISSIONS = 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', self::PERMISSIONS);

        $csp = $headers->get('Content-Security-Policy');
        if ($csp === null || $csp === '') {
            $headers->set('Content-Security-Policy', "frame-ancestors 'self'");
        } elseif (! str_contains($csp, 'frame-ancestors')) {
            $headers->set('Content-Security-Policy', rtrim($csp, '; ')."; frame-ancestors 'self'");
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', self::HSTS);
        }

        $headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
