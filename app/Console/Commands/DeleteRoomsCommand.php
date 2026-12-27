<?php

namespace App\Console\Commands;

use App\Models\Room;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class DeleteRoomsCommand extends Command
{
    private const UNPLAYED_AFTER_DAYS = 1;

    private const STALE_AFTER_DAYS = 9;

    protected $signature = 'delete:rooms';

    protected $description = 'Delete old rooms and rooms with non-existent users';

    public function handle(): int
    {
        $deleted = $this->deleteUnplayedRooms()
            + $this->deleteStaleRooms()
            + $this->deleteOrphanedRooms();

        $this->info("Deleted {$deleted} room(s).");

        return self::SUCCESS;
    }

    /** Every cleanup rule leaves tournament rooms alone. */
    private function casualRooms(): Builder
    {
        return Room::whereNull('tournament_id');
    }

    /** No move played and idle for over a day. */
    private function deleteUnplayedRooms(): int
    {
        // Piece placement and side to move, so that a " resign" suffix still matches.
        [$placement, $side] = explode(' ', Room::INITIAL_FEN);

        return $this->casualRooms()
            ->where('modified_at', '<', now()->subDays(self::UNPLAYED_AFTER_DAYS))
            ->where(fn ($query) => $query->whereNull('moves')->orWhereIn('moves', ['', '[]']))
            ->where('fen', 'LIKE', "{$placement} {$side}%")
            ->delete();
    }

    private function deleteStaleRooms(): int
    {
        $cutoff = now()->subDays(self::STALE_AFTER_DAYS);

        // Old rooms with no host and no result.
        $deleted = $this->casualRooms()
            ->where('modified_at', '<', $cutoff)
            ->whereNull('host_id')
            ->whereNull('result')
            ->delete();

        // Finished rooms that never had a guest (any age).
        $deleted += $this->casualRooms()
            ->whereNotNull('host_id')
            ->whereNotNull('result')
            ->whereNull('guest_id')
            ->delete();

        // Old finished rooms matching this FEN pattern.
        $deleted += $this->casualRooms()
            ->where('modified_at', '<', $cutoff)
            ->whereNotNull('host_id')
            ->whereNotNull('result')
            ->where('fen', 'LIKE', '% - - 0 1%')
            ->delete();

        return $deleted;
    }

    /** Host or guest no longer exists. */
    private function deleteOrphanedRooms(): int
    {
        return $this->casualRooms()
            ->where(fn ($query) => $query
                ->whereNotIn('host_id', User::select('id'))
                ->orWhereNotIn('guest_id', User::select('id')))
            ->delete();
    }
}
