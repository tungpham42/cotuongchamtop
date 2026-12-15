<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The one authoritative chess clock of a room.
 *
 * Browsers never send time values. The clock is derived from the saved room (side to move in the
 * FEN, moves, result, resignation) and from the server's own time. A row is written only when
 * something changes; the remaining time of the running side is computed on every read.
 */
class RoomTimer extends Model
{
    protected $fillable = [
        'room_code', 'red_ms', 'black_ms', 'increment_ms', 'turn', 'turn_started_ms', 'over', 'result', 'rev',
    ];

    protected $casts = [
        'red_ms' => 'integer',
        'black_ms' => 'integer',
        'increment_ms' => 'integer',
        'turn_started_ms' => 'integer',
        'over' => 'boolean',
        'rev' => 'integer',
    ];

    public static function nowMs(): int
    {
        return (int) now()->getPreciseTimestamp(3);
    }

    /** Clocks that are ticking right now. */
    public function scopeRunning($query)
    {
        return $query->where('over', false)->whereNotNull('turn');
    }

    /** Bring the room's timer in line with the room, creating it on first use. */
    public static function syncWith(Room $room): self
    {
        // Cheap path for polling: nothing to change, so take no locks.
        $timer = static::where('room_code', $room->code)->first();
        if ($timer) {
            $probe = clone $timer;
            $probe->advance($room, static::nowMs());
            if (!$probe->isDirty()) {
                return $timer;
            }
        }

        return DB::transaction(function () use ($room) {
            // Always lock the room before the timer, the same order as the result endpoints.
            $fresh = Room::where('code', $room->code)->lockForUpdate()->firstOrFail();

            $initial = (int) config('xiangqi.clock_seconds', 900) * 1000;
            $created = static::query()->insertOrIgnore([
                'room_code' => $fresh->code,
                'red_ms' => $initial,
                'black_ms' => $initial,
                'increment_ms' => (int) config('xiangqi.clock_increment', 0) * 1000,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $timer = static::where('room_code', $fresh->code)->lockForUpdate()->firstOrFail();
            $timer->advance($fresh, static::nowMs());

            if ($created || $timer->isDirty()) {
                if ($timer->isDirty()) {
                    $timer->rev++;
                    $timer->save();
                }
                $timer->mirrorToRoom();
            }

            return $timer;
        });
    }

    public function remainingMs(string $side, ?int $now = null): int
    {
        $left = (int) $this->{"{$side}_ms"};

        if (!$this->over && $this->turn === $side) {
            $left -= max(0, ($now ?? static::nowMs()) - (int) $this->turn_started_ms);
        }

        return max(0, $left);
    }

    public function timedOut(): bool
    {
        return $this->over && $this->result !== null;
    }

    /** The value stored in rooms.result: '1' red wins, '-1' black wins. */
    public function resultCode(): ?string
    {
        return ['red' => '1', 'black' => '-1'][$this->result] ?? null;
    }

    /** What every browser receives. */
    public function state(): array
    {
        $now = static::nowMs();

        return [
            'code' => $this->room_code,
            'red_ms' => $this->remainingMs('red', $now),
            'black_ms' => $this->remainingMs('black', $now),
            'turn' => $this->turn,
            'over' => $this->over,
            'result' => $this->result,
            'rev' => $this->rev,
        ];
    }

    /** Apply the room's current position to this clock (in memory only). */
    private function advance(Room $room, int $now): void
    {
        if ($this->over) {
            return;
        }

        // A fallen flag beats whatever happened afterwards.
        if ($this->turn && $this->remainingMs($this->turn, $now) === 0) {
            $this->result = $this->turn === 'red' ? 'black' : 'red';
            $this->stop($now);
            return;
        }

        if ($room->result !== null || $room->resignedSide()) {
            $this->stop($now);
            return;
        }

        $position = explode(' ', (string) $room->fen);
        $initial = explode(' ', Room::INITIAL_FEN);
        // The clocks stay frozen until the first move has been played.
        $started = $room->moveList()
            || $position[0] !== $initial[0]
            || ($position[1] ?? 'r') !== $initial[1];
        $next = $started ? (($position[1] ?? 'r') === 'b' ? 'black' : 'red') : null;

        if ($next === $this->turn) {
            return;
        }

        if ($this->turn) {
            $column = "{$this->turn}_ms";
            $this->{$column} = $this->remainingMs($this->turn, $now) + $this->increment_ms;
        }
        $this->turn = $next;
        $this->turn_started_ms = $next ? $now : null;
    }

    private function stop(int $now): void
    {
        if ($this->turn) {
            $this->{"{$this->turn}_ms"} = $this->remainingMs($this->turn, $now);
        }
        $this->turn = null;
        $this->turn_started_ms = null;
        $this->over = true;
    }

    /** Keep rooms.red_time / black_time (lobby list, admin pages) showing the same numbers. */
    private function mirrorToRoom(): void
    {
        DB::table('rooms')->where('code', $this->room_code)->update([
            'red_time' => (int) ceil($this->red_ms / 1000),
            'black_time' => (int) ceil($this->black_ms / 1000),
            // MySQL would otherwise bump this "ON UPDATE CURRENT_TIMESTAMP" column.
            'modified_at' => DB::raw('modified_at'),
        ]);
    }
}
