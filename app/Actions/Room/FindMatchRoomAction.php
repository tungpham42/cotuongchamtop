<?php

namespace App\Actions\Room;

use App\Models\Room;
use Atrox\Haikunator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * "Find match": put the player into a "Not started" room where somebody is already
 * waiting, and only open a new room when nobody is.
 *
 * "Waiting" means a live seat (Room::occupySeat, kept alive by the room page's
 * heartbeat), so it covers every way a room can be opened (matchmaking, lobby,
 * invite link) and skips rooms that were abandoned.
 *
 * Two pools, as before: logged-in players join ranked rooms (host_id), guests join
 * casual rooms (no account columns). Password, tournament and started rooms are
 * never joined, and Cờ úp is queued apart from the normal game.
 */
class FindMatchRoomAction
{
    /**
     * A waiting player's heartbeat keeps rooms.modified_at fresh (see
     * RoomController::presence), so older rooms need no seat lookup.
     */
    public const WAITING_WINDOW_SECONDS = 300;

    /**
     * @param  string $identity Seat identity: 'u:{userId}' or 's:{sessionId}'.
     * @return array{room: Room, side: string, matched: bool}
     */
    public function execute(string $identity, bool $hiddenPieces = false): array
    {
        // One matchmaking decision at a time: two players must not take the same
        // seat, nor both open a room because neither saw the other.
        return Cache::lock('matchmaking', 10)->block(5, fn () => DB::transaction(
            fn () => $this->match($identity, $hiddenPieces)
        ));
    }

    private function match(string $identity, bool $hiddenPieces): array
    {
        [$type, $id] = explode(':', $identity, 2);
        $ranked = $type === 'u';
        $hostColumn = $ranked ? 'host_id' : 'host_session';
        $guestColumn = $ranked ? 'guest_id' : 'guest_session';

        // The room this player already holds a seat in, if any.
        $own = $this->notStarted($hiddenPieces)
            ->where(fn ($q) => $q->where($hostColumn, $id)->orWhere($guestColumn, $id))
            ->orderByDesc('modified_at')
            ->lockForUpdate()
            ->first();
        $ownSide = $own ? ((string) $own->{$hostColumn} === $id ? 'red' : 'black') : null;

        if ($own && $this->isTakenByOther($own, $this->opposite($ownSide), $identity)) {
            return $this->seat($own, $ownSide, $identity, true);
        }

        if ($found = $this->findWaitingRoom($identity, $ranked, $id, $hiddenPieces, $own?->code)) {
            [$room, $side] = $found;
            $own?->leaveSeat($ownSide, $identity);

            return $this->seat($room, $side, $identity, true);
        }

        // Nobody is waiting: keep hosting our own room, or open one.
        if ($own && $ownSide === 'red') {
            return $this->seat($own, 'red', $identity, false);
        }

        $room = Room::create([
            'code'             => md5(time() . $id . uniqid('', true)),
            'fen'              => Room::INITIAL_FEN,
            'is_hidden_pieces' => $hiddenPieces,
            'name'             => Haikunator::haikunate(['tokenLength' => 0, 'delimiter' => ' ']),
            $hostColumn        => $id,
            'red_time'         => 600,
            'black_time'       => 600,
            'modified_at'      => now(),
        ]);

        return $this->seat($room, 'red', $identity, false);
    }

    /** Rooms the lobby shows as "Not started" that matchmaking may use. */
    private function notStarted(bool $hiddenPieces)
    {
        return Room::query()
            ->hiddenPieces($hiddenPieces)
            ->whereNull('result')
            ->whereNull('tournament_id')
            ->where(fn ($q) => $q->whereNull('pass')->orWhere('pass', ''))
            ->where('fen', Room::INITIAL_FEN);
    }

    /**
     * The most recently active room with a player waiting, claimed for this player.
     *
     * @return array{0: Room, 1: string}|null The room and the free side.
     */
    private function findWaitingRoom(string $identity, bool $ranked, string $id, bool $hiddenPieces, ?string $skip): ?array
    {
        $query = $this->notStarted($hiddenPieces)
            ->where('modified_at', '>=', now()->subSeconds(self::WAITING_WINDOW_SECONDS))
            ->when($skip, fn ($q) => $q->where('code', '!=', $skip))
            ->orderByDesc('modified_at');

        if ($ranked) {
            // guest_id already set means the seat is reserved (challenge, rematch).
            $query->whereNotNull('host_id')
                ->where('host_id', '!=', $id)
                ->where(fn ($q) => $q->whereNull('guest_id')->orWhere('guest_id', $id))
                ->whereNull('host_session')
                ->whereNull('guest_session');
        } else {
            $query->whereNull('host_id')->whereNull('guest_id');
        }

        foreach ($query->pluck('code') as $code) {
            // A fresh rematch room belongs to its two players while they are on their way.
            if (Cache::has("room_{$code}_reserved")) {
                continue;
            }

            $room = $this->notStarted($hiddenPieces)->where('code', $code)->lockForUpdate()->first();
            if (!$room || !($side = $this->freeSide($room, $identity, $ranked))) {
                continue;
            }

            if ($ranked) {
                $room->guest_id = $id;
            } else {
                // Record both sessions, so rematch and match status recognise the players.
                $waiting = $this->opposite($side);
                $room->{$this->sessionColumn($waiting)} = $this->sessionOf($room->seatOccupant($waiting));
                $room->{$this->sessionColumn($side)} = $id;
            }

            return [$room, $side];
        }

        return null;
    }

    /** The side this player can take opposite a waiting opponent, or null if the room has none. */
    private function freeSide(Room $room, string $identity, bool $ranked): ?string
    {
        if ($ranked) {
            // Only the host (Red) of a ranked room can be waited on; we join as the guest.
            return $room->seatOccupant('red') === "u:{$room->host_id}"
                && !$this->isTakenByOther($room, 'black', $identity) ? 'black' : null;
        }

        $red = $this->isTakenByOther($room, 'red', $identity);
        $black = $this->isTakenByOther($room, 'black', $identity);

        return $red === $black ? null : ($red ? 'black' : 'red');
    }

    /** Take the seat at once, before the room page has loaded and sent its first heartbeat. */
    private function seat(Room $room, string $side, string $identity, bool $matched): array
    {
        $room->modified_at = now();
        $room->save();
        $room->occupySeat($side, $identity);

        return ['room' => $room, 'side' => $side, 'matched' => $matched];
    }

    private function isTakenByOther(Room $room, string $side, string $identity): bool
    {
        $occupant = $room->seatOccupant($side);

        return $occupant !== null && $occupant !== $identity;
    }

    private function opposite(string $side): string
    {
        return $side === 'red' ? 'black' : 'red';
    }

    private function sessionColumn(string $side): string
    {
        return $side === 'red' ? 'host_session' : 'guest_session';
    }

    /** The session id behind a seat, if it is an anonymous one that fits the column. */
    private function sessionOf(?string $identity): ?string
    {
        if ($identity === null || !str_starts_with($identity, 's:')) {
            return null;
        }

        $session = substr($identity, 2);

        return strlen($session) <= 32 ? $session : null;
    }
}
