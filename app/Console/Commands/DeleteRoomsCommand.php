<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Models\Room;
use App\Models\User;
use Illuminate\Console\Command;

class DeleteRoomsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'delete:rooms';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete old rooms and rooms with non-existent users';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $days = 9; // Number of days after which rooms should be deleted
        $date = Carbon::now()->subDays($days);

        $this->deleteUnplayedRooms();

        Room::where('modified_at', '<', $date)
            ->whereNull('host_id')
            ->whereNull('result')
            ->whereNull('tournament_id')
            ->delete();

        Room::whereNotNull('host_id')
            ->whereNotNull('result')
            ->whereNull('guest_id')
            ->whereNull('tournament_id')
            ->delete();

        Room::where('modified_at', '<', $date)
            ->whereNotNull('host_id')
            ->whereNotNull('result')
            ->whereNull('tournament_id')
            ->where('fen', 'LIKE', '% - - 0 1%')
            ->delete();

        // Delete rooms where host_id or guest_id doesn't exist in users table
        Room::whereNotIn('host_id', User::pluck('id')->toArray())
            ->orWhereNotIn('guest_id', User::pluck('id')->toArray())
            ->whereNull('tournament_id')
            ->delete();

        $this->info('Unplayed rooms older than 1 day, finished or abandoned rooms and rooms with missing users have been deleted.');
    }

    /**
     * Delete rooms in which no move was ever played and that have been idle for over a day.
     *
     * Both checks are needed: a normal room records `moves` only when the client sends one,
     * so an empty list alone does not prove that the board was never touched.
     */
    private function deleteUnplayedRooms(): void
    {
        // Piece placement and side to move, so that a " resign" suffix still matches.
        [$placement, $side] = explode(' ', Room::INITIAL_FEN);

        Room::where('modified_at', '<', Carbon::now()->subDay())
            ->where(function ($query) {
                $query->whereNull('moves')->orWhereIn('moves', ['', '[]']);
            })
            ->where('fen', 'LIKE', "{$placement} {$side}%")
            ->whereNull('tournament_id')
            ->delete();
    }
}
