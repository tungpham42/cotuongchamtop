<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectPublicPathUrls
{
    public function handle(Request $request, Closure $next)
    {
        // Only redirect safe methods; never break POST/PUT/etc.
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        // Raw path as the client requested it (before any internal rewrite).
        $path = parse_url($request->getRequestUri(), PHP_URL_PATH) ?: '/';

        // Same rule as AppServiceProvider::stripPublicPrefix():
        // whole segments only, so /publications is untouched.
        $clean = preg_replace('#/(?:public|index\.php)(?=/|$)#i', '', $path);

        if ($clean === null || $clean === $path) {
            return $next($request);
        }

        $clean = $clean === '' ? '/' : $clean;
        $query = $request->getQueryString();

        return redirect()->to(
            $request->getSchemeAndHttpHost() . $clean . ($query !== null && $query !== '' ? '?' . $query : ''),
            301
        );
    }
}
