<?php

namespace App\Actions\User;

use App\Models\User;

class TouchLastSeenAction
{
    /**
     * The single place that writes users.last_seen_at.
     *
     * Uses the base query builder so that being online does not bump updated_at
     * or fire model events, and an unknown id never inserts a row.
     */
    public function execute(int $userId): void
    {
        try {
            User::whereKey($userId)->toBase()->update(['last_seen_at' => now()]);
        } catch (\Throwable $e) {
            // Presence tracking must never break the request it rides on.
            report($e);
        }
    }
}
