<?php

namespace App\Models;

use App\Support\HiddenXiangqi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Room extends Model
{
    use HasFactory;

    protected $primaryKey = 'code';
    protected $keyType = 'string';
    public $incrementing = false;
    public const INITIAL_FEN = 'rnbakabnr/9/1c5c1/p1p1p1p1p/9/9/P1P1P1P1P/1C5C1/9/RNBAKABNR r - - 0 1';

    public $fillable = [
        'code', 'fen', 'is_hidden_pieces', 'moves', 'result', 'name', 'host_id', 'guest_id',
        'host_session', 'guest_session', 'pass', 'red_time', 'black_time',
        'active_player', 'last_update', 'modified_at', 'tournament_id',
        'tournament_round', 'next_room_code', 'host_score', 'guest_score', 'host_elo', 'guest_elo'
    ];

    protected $casts = ['is_hidden_pieces' => 'boolean'];

    // The secret shuffle of a Cờ úp room: it must never reach a client (JSON, broadcasts).
    protected $hidden = ['hidden_deal'];

    protected static function booted(): void
    {
        // Every Cờ úp room gets its own shuffle, however it is created.
        static::saving(function (Room $room) {
            if ($room->is_hidden_pieces && empty($room->hidden_deal)) {
                $room->hidden_deal = json_encode(HiddenXiangqi::deal());
            }
        });

        // The server clock follows the room, whichever endpoint changed it.
        static::updated(function (Room $room) {
            if ($room->wasChanged(['fen', 'result'])) {
                RoomTimer::syncWith($room);
            }
        });
        // A new room never inherits the clock of an earlier one with the same code.
        static::created(fn (Room $room) => RoomTimer::where('room_code', $room->code)->delete());
        static::deleted(fn (Room $room) => RoomTimer::where('room_code', $room->code)->delete());
    }

    // --- Cờ úp ---

    /** @return string[] Moves played so far ("b2e2"). */
    public function moveList(): array
    {
        $moves = $this->moves ? json_decode($this->moves, true) : [];
        return is_array($moves) ? $moves : [];
    }

    /** The current Cờ úp position, rebuilt from the shuffle and the move list. */
    public function hiddenGame(): HiddenXiangqi
    {
        return HiddenXiangqi::replay(json_decode($this->hidden_deal, true), $this->moveList());
    }

    /** Which side resigned ('red' | 'black'), as recorded in the FEN suffix. */
    public function resignedSide(): ?string
    {
        return preg_match('/resign-(red|black)/', (string) $this->fen, $m) ? $m[1] : null;
    }

    // --- Seats: who is in the room right now ---
    //
    // A seat is "taken" while its browser keeps sending a heartbeat (POST /api/room/{code}/presence).
    // Seats live in the cache, not in the rooms table, so they work for every kind of room (invite
    // link, matchmaking, lobby rooms with no user ids) and vanish on their own when a tab closes.

    /** Seconds a seat stays taken after the last heartbeat of its browser. */
    public const SEAT_TTL = 40;

    private static function seatKey(string $code, string $side): string
    {
        return "room_{$code}_seat_{$side}";
    }

    /** Record that `$identity` ('u:12' for a user, 's:abc' for a browser session) sits at `$side` right now. */
    public function occupySeat(string $side, string $identity): void
    {
        Cache::put(self::seatKey($this->code, $side), $identity, now()->addSeconds(self::SEAT_TTL));
    }

    /** Free a seat, but only if `$identity` is the one sitting there (a tab being closed). */
    public function leaveSeat(string $side, string $identity): void
    {
        $key = self::seatKey($this->code, $side);
        if (Cache::get($key) === $identity) {
            Cache::forget($key);
        }
    }

    public function seatOccupant(string $side): ?string
    {
        return Cache::get(self::seatKey($this->code, $side));
    }

    /** Two different people are in the room, one on each side. */
    public function bothSeatsFilled(): bool
    {
        $red = $this->seatOccupant('red');
        $black = $this->seatOccupant('black');

        return $red !== null && $black !== null && $red !== $black;
    }

    /** Has the game really begun? True from the first move on (the clocks follow the same rule). */
    public function hasStarted(): bool
    {
        $position = explode(' ', (string) $this->fen);
        $initial = explode(' ', self::INITIAL_FEN);

        return (bool) $this->moveList()
            || $position[0] !== $initial[0]
            || ($position[1] ?? 'r') !== $initial[1];
    }

    /** A room that has not begun and is still missing a player: no move may be played, no clock runs. */
    public function awaitingPlayers(): bool
    {
        return is_null($this->result) && !$this->hasStarted() && !$this->bothSeatsFilled();
    }

    // --- Relationships ---

    public function host() { return $this->belongsTo(User::class, 'host_id'); }
    public function guest() { return $this->belongsTo(User::class, 'guest_id'); }
    public function tournament() { return $this->belongsTo(Tournament::class); }

    // --- Scopes (For clean queries) ---

    /** Cờ úp rooms when $hidden is true, normal rooms otherwise. */
    public function scopeHiddenPieces($query, bool $hidden)
    {
        return $hidden
            ? $query->where('is_hidden_pieces', true)
            : $query->where(fn($q) => $q->where('is_hidden_pieces', false)->orWhereNull('is_hidden_pieces'));
    }

    /** Rooms the user takes part in, as host or guest. */
    public function scopeForPlayer($query, int $id)
    {
        return $query->where(fn($q) => $q->where('host_id', $id)->orWhere('guest_id', $id));
    }

    /**
     * Rooms that are genuinely live: they have a host, no result yet, and saw
     * activity inside the freshness window (config xiangqi.live_window_hours).
     *
     * A game abandoned without a result keeps result = NULL forever, so
     * without the window it would be listed as "live" for days. A window of 0
     * disables the cutoff.
     */
    public function scopeLive($query)
    {
        $query->whereNotNull('host_id')->whereNull('result');

        $hours = (int) config('xiangqi.live_window_hours', 24);
        if ($hours > 0) {
            $query->where('modified_at', '>=', now()->subHours($hours));
        }

        return $query;
    }

    public function scopeOngoing($query)
    {
        return $query->whereNull('result')
            ->where(fn($q) => $q->whereNotNull('host_id')->orWhereNotNull('host_session'))
            ->where(fn($q) => $q->whereNotNull('guest_id')->orWhereNotNull('guest_session'));
    }

    public function scopeAvailableForAnonymousMatch($query, $fen)
    {
        return $query->whereNotNull('host_session')
            ->whereNull('guest_session')
            ->whereNull('result')
            ->whereNull('pass')
            ->where('fen', $fen)
            ->where('modified_at', '>', now()->subSeconds(15))
            ->orderByDesc('modified_at');
    }

    // --- Business Logic (Timers & State) ---

    public function hasTimedOut(): bool
    {
        if (!$this->active_player || $this->active_player === 'waiting' || str_starts_with($this->active_player, 'paused:')) {
            return false;
        }

        $elapsed = $this->getSecondsSinceLastUpdate();
        $moveElapsed = $this->getBufferedMoveElapsed() + $elapsed;

        if ($this->active_player === 'red') {
            return ($moveElapsed >= 120 || (float) $this->red_time - $elapsed <= 0);
        }

        return ($moveElapsed >= 120 || (float) $this->black_time - $elapsed <= 0);
    }

    public function processTimeout(): bool
    {
        if ($this->active_player === 'red') {
            return $this->update(['result' => '-1', 'modified_at' => now()]);
        }
        if ($this->active_player === 'black') {
            return $this->update(['result' => '1', 'modified_at' => now()]);
        }
        return false;
    }

    public function switchTurn(string $currentPlayer): void
    {
        $elapsed = $this->getSecondsSinceLastUpdate();
        $totalMoveElapsed = $this->getBufferedMoveElapsed() + $elapsed;

        if ($elapsed > 0) {
            if ($currentPlayer === 'red') {
                $this->red_time = $totalMoveElapsed >= 120 ? 0 : max(0, (float)$this->red_time - $elapsed);
            } else {
                $this->black_time = $totalMoveElapsed >= 120 ? 0 : max(0, (float)$this->black_time - $elapsed);
            }
        }

        Cache::forget("room_{$this->code}_move_elapsed");

        $this->active_player = $currentPlayer === 'red' ? 'black' : 'red';
        $this->last_update = now();
        $this->modified_at = now();
        $this->save();
    }

    public function getCalculatedTimes(): array
    {
        $redTime = (float) $this->red_time;
        $blackTime = (float) $this->black_time;
        $moveElapsed = $this->getBufferedMoveElapsed();

        $activePlayer = str_starts_with($this->active_player ?? '', 'paused:')
            ? explode(':', $this->active_player)[1]
            : $this->active_player;

        if ($this->active_player && !str_starts_with($this->active_player, 'paused:')) {
            $elapsed = $this->getSecondsSinceLastUpdate();
            $moveElapsed += $elapsed;

            if ($activePlayer === 'red') {
                $redTime = max(0, $redTime - $elapsed);
                if ($moveElapsed >= 120) $redTime = 0;
            } elseif ($activePlayer === 'black') {
                $blackTime = max(0, $blackTime - $elapsed);
                if ($moveElapsed >= 120) $blackTime = 0;
            }
        }

        return [
            'red_time'      => round($redTime, 3),
            'black_time'    => round($blackTime, 3),
            'move_elapsed'  => round($moveElapsed, 3),
            'active_player' => $this->active_player,
        ];
    }

    // --- Helpers ---

    private function getSecondsSinceLastUpdate(): float
    {
        $lastUpdate = $this->last_update ? Carbon::parse($this->last_update) : now();
        return $lastUpdate->diffInMilliseconds(now()) / 1000;
    }

    private function getBufferedMoveElapsed(): float
    {
        return (float) Cache::get("room_{$this->code}_move_elapsed", 0);
    }
}
