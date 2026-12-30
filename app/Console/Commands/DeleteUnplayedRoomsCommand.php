<?php

namespace App\Console\Commands;

use App\Models\Room;
use Illuminate\Console\Command;

class DeleteUnplayedRoomsCommand extends Command
{
    protected $signature = 'delete:unplayedrooms';

    protected $description = 'Delete unplayed rooms (initial position) that belong to no tournament';

    public function handle(): int
    {
        $deleted = Room::whereNull('tournament_id')
            ->where('fen', Room::INITIAL_FEN)
            ->where(fn ($query) => $query->whereNull('moves')->orWhereIn('moves', ['', '[]']))
            ->delete();

        $this->info("Deleted {$deleted} unplayed room(s).");

        return self::SUCCESS;
    }
}
