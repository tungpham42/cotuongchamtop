<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * Do not send the script-readable XSRF-TOKEN cookie. Pages pass the token
     * from the csrf-token meta tag / @csrf field instead.
     *
     * @var bool
     */
    protected $addHttpCookie = false;

    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        '/createRoom',
        '/changePass',
        '/doiPass',
        '/processMail',
        '/xulyMail',
        '/updateFEN',
        '/payos/webhook',
        'auth/google/onetap',
        '/test-*'  // Allow all test routes
    ];

    /**
     * Determine if the request has a URI that should pass through CSRF verification.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function inExceptArray($request)
    {
        // Bypass CSRF in non-production environments
        if (app()->environment() !== 'production') {
            return true;
        }

        return parent::inExceptArray($request);
    }
}
