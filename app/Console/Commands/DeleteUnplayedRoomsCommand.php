<?php

namespace App\Console\Commands;

use App\Models\Room;
use Illuminate\Console\Command;

class DeleteUnplayedRoomsCommand extends Command
{
    /** A waiting player's heartbeat keeps modified_at fresh, so recently touched rooms are left alone. */
    private const IDLE_MINUTES = 60;

    protected $signature = 'delete:unplayedrooms';

    protected $description = 'Delete unplayed rooms (initial position) that belong to no tournament';

    public function handle(): int
    {
        $deleted = Room::whereNull('tournament_id')
            ->where('fen', Room::INITIAL_FEN)
            ->where(fn ($query) => $query->whereNull('moves')->orWhereIn('moves', ['', '[]']))
            ->where('modified_at', '<', now()->subMinutes(self::IDLE_MINUTES))
            ->delete();

        $this->info("Deleted {$deleted} unplayed room(s).");

        return self::SUCCESS;
    }
}
