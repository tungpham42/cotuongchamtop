<?php

namespace App\Listeners;

use App\Actions\User\TouchLastSeenAction;
use Illuminate\Auth\Events\Login;

class UpdateLastSeenOnLogin
{
    public function __construct(private TouchLastSeenAction $touchLastSeen) {}

    /**
     * Fires for every session login: password, social, Google One Tap,
     * registration and "remember me".
     */
    public function handle(Login $event): void
    {
        $this->touchLastSeen->execute((int) $event->user->getAuthIdentifier());
    }
}
