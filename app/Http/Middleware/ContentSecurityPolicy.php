<?php

namespace App\Http\Middleware;

use Closure;

class ContentSecurityPolicy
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

        return $response;
    }
}
