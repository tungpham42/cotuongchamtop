<?php

namespace App\Http\Middleware;

use Closure;

class SecurityHeaders
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        $strict = "default-src 'self'; object-src 'none'; base-uri 'self'";
        $enforced = "object-src 'none'; base-uri 'self'; frame-ancestors 'none'";

        if (config('security.csp_enforce_default_src')) {
            $enforced = $strict . "; frame-ancestors 'none'";
        } else {
            $response->headers->set('Content-Security-Policy-Report-Only', $strict);
        }

        // headers->set() also works on redirects, file downloads and streams.
        $response->headers->set('Content-Security-Policy', $enforced);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Keep a stricter value a route set itself (the ops page sends "no-referrer").
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        // Only a page that renders the video call may use the camera and microphone
        // (layouts/partials/videoCall sets the flag).
        $media = $request->attributes->get('allow_media') ? '(self)' : '()';
        $response->headers->set('Permissions-Policy', "camera=$media, microphone=$media, geolocation=()");

        // PHP adds X-Powered-By outside the response object when expose_php is on.
        $response->headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
