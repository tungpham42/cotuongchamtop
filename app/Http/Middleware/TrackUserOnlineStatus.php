<?php

namespace App\Http\Middleware;

use App\Actions\User\TouchLastSeenAction;
use Closure;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

class TrackUserOnlineStatus
{
    public function __construct(private TouchLastSeenAction $touchLastSeen) {}

    /**
     * Record activity for the signed-in user on every web and API request.
     *
     * Runs before the controller so the page being rendered shows the current time.
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            if ($userId = $this->resolveUserId($request)) {
                $this->touchLastSeen->execute($userId);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $next($request);
    }

    private function resolveUserId(Request $request): ?int
    {
        // Web routes: the session has been started, so the guard knows the user.
        if ($request->hasSession()) {
            $id = Auth::guard('web')->id();
        } elseif ($request->bearerToken()) {
            $id = Auth::guard('api')->id();
        } else {
            // The site's own AJAX calls to /api send the session cookie, but the
            // api group does not start a session.
            $id = $this->userIdFromSessionCookie($request);
        }

        return $id ? (int) $id : null;
    }

    /**
     * Read the user id from the session cookie without logging the user in or
     * saving the session, so API controllers behave exactly as before.
     */
    private function userIdFromSessionCookie(Request $request): ?int
    {
        $name = config('session.cookie');
        $cookie = $request->cookies->get($name);

        if (!is_string($cookie) || $cookie === '') {
            return null;
        }

        $encrypter = Crypt::getFacadeRoot();
        $sessionId = CookieValuePrefix::validate(
            $name,
            Crypt::decryptString($cookie),
            $encrypter->getAllKeys()
        );

        if (!$sessionId) {
            return null;
        }

        $session = new Store(
            $name,
            clone app('session')->driver()->getHandler(),
            $sessionId,
            config('session.serialization', 'php')
        );
        $session->start();

        $id = $session->get(Auth::guard('web')->getName());

        return $id ? (int) $id : null;
    }
}
