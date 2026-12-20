<?php

namespace App\Http\Controllers;

use DB;
use Exception;
use App\Models\Room;
use App\Models\RoomTimer;
use App\Models\User;
use App\Models\KarmaLog;
use App\Events\RoomUpdated;
use App\Actions\Room\UpdateRoomEloAction;
use App\Actions\User\AwardMatchPlayedKarmaAction;
use App\Actions\User\AwardMatchWinKarmaAction;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Atrox\Haikunator;
use DataTables;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Jobs\QuickMatchJob;
use App\Presenters\RoomDataTablePresenter;
use App\Events\WebRtcSignal;
use App\Events\RematchUpdated;
use Illuminate\Support\Facades\Cache;

class RoomController extends Controller
{
    public const INITIAL_FEN = 'rnbakabnr/9/1c5c1/p1p1p1p1p/9/9/P1P1P1P1P/1C5C1/9/RNBAKABNR r - - 0 1';

    /**
     * Seconds a player may spend on a single move before losing on time.
     * Mirrors the hard-coded 120 in Room::hasTimedOut() / Room::getCalculatedTimes().
     */
    private const MOVE_TIME_LIMIT = 120;

    /** Lobby table filters accepted by getRoomsData() (?scope=...&variant=...). */
    public const LIST_SCOPE_PUBLIC = 'public';
    public const LIST_SCOPE_PRIVATE = 'private';
    public const LIST_SCOPE_AUTH = 'auth';
    public const LIST_VARIANT_STANDARD = 'standard';
    public const LIST_VARIANT_COUP = 'coup';

    /**
     * Unified logic for generating Room DataTables using the app's active locale.
     *
     * Every call first settles the rooms whose clock has run out, so the table it
     * returns is never stale. The JSON also carries `next_timeout_in` (seconds until
     * the next running clock expires, or null) so the lobby can schedule its own
     * refresh for that exact moment instead of waiting for somebody to make a move.
     */
    public function getRoomsData(Request $request): JsonResponse
    {
        if (!$request->ajax()) {
            return response()->json([]);
        }

        $nextTimeoutIn = $this->settleTimedOutRooms();

        // Deliberately NOT selecting red_time / black_time / active_player here: the
        // sweep above has already written any timeout into `result`, which is the single
        // source of truth the presenter renders from.
        // `moves` only serves to tell the preview which pieces are still face-down.
        $rooms = Room::select(['fen', 'code', 'host_id', 'guest_id', 'result', 'name', 'pass', 'modified_at', 'is_hidden_pieces', 'hidden_deal', 'moves']);

        // The lobby shows three tables (public / private / ranked) and each one can be
        // switched between the normal game and Cờ úp. Both filters are optional, so a
        // request without them still returns every room as before.
        $this->applyRoomListFilters($rooms, (string) $request->query('scope', ''), (string) $request->query('variant', ''));

        // Instantiate the presenter dynamically using the active app locale
        $presenter = new RoomDataTablePresenter(app()->getLocale());

        return Datatables::of($rooms)
            ->addColumn('code', fn($row) => $presenter->formatCode($row))
            ->addColumn('turn', fn($row) => $presenter->formatTurn($row))
            ->addColumn('result', fn($row) => $presenter->formatResult($row))
            ->addColumn('action', fn($row) => $presenter->formatAction($row))
            ->addColumn('time', fn($row) => $presenter->formatTime($row))
            ->escapeColumns([])
            ->orderColumn('code', 'code $1')
            ->orderColumn('result', 'result $1')
            ->orderColumn('time', 'modified_at $1')
            ->filterColumn('code', function($query, $keyword) {
                $query->where(function($query) use ($keyword) {
                    $query->orWhere('code', 'like', '%' . $keyword . '%')
                          ->orWhere('name', 'like', '%' . $keyword . '%');
                });
            })
            ->filterColumn('time', function($query, $keyword) {
                $query->whereRaw("modified_at like ?", ["%{$keyword}%"]);
            })
            // The presenter still reads `pass` from the model, but the raw room password
            // must never be shipped to every lobby visitor in the JSON payload.
            ->removeColumn('pass')
            ->removeColumn('moves')
            ->with('next_timeout_in', $nextTimeoutIn)
            ->rawColumns(['code', 'turn', 'result', 'action', 'time'])
            ->make(true);
    }

    /**
     * Narrow the lobby query to one table and one variant.
     *
     *  scope   public  - casual rooms (no host account) without a password
     *          private - casual rooms (no host account) protected by a password
     *          auth    - ranked rooms created by a logged-in player (host_id set)
     *  variant standard - normal xiangqi
     *          coup     - Cờ úp (hidden pieces)
     *
     * Unknown values are ignored rather than rejected, so a stale or hand-edited
     * query string simply falls back to the unfiltered list.
     */
    private function applyRoomListFilters($query, string $scope, string $variant): void
    {
        switch ($scope) {
            case self::LIST_SCOPE_PUBLIC:
                $query->whereNull('host_id')
                      ->where(fn ($q) => $q->whereNull('pass')->orWhere('pass', ''));
                break;
            case self::LIST_SCOPE_PRIVATE:
                $query->whereNull('host_id')
                      ->whereNotNull('pass')
                      ->where('pass', '!=', '');
                break;
            case self::LIST_SCOPE_AUTH:
                $query->whereNotNull('host_id');
                break;
        }

        switch ($variant) {
            case self::LIST_VARIANT_STANDARD:
                $query->where(fn ($q) => $q->where('is_hidden_pieces', false)->orWhereNull('is_hidden_pieces'));
                break;
            case self::LIST_VARIANT_COUP:
                $query->where('is_hidden_pieces', true);
                break;
        }
    }

    /**
     * Finish every ongoing room whose active player has run out of time, tell the
     * lobby about each one, and report when the next running clock will expire.
     *
     * @return float|null Seconds until the next clock expires, null if no clock is running.
     */
    private function settleTimedOutRooms(): ?float
    {
        $nextTimeoutIn = null;
        $settled = [];

        // Only rooms with a clock that is actually ticking can time out
        // ('waiting' and 'paused:*' never do, see Room::hasTimedOut()).
        $candidates = Room::ongoing()->whereIn('active_player', ['red', 'black'])->get();

        foreach ($candidates as $candidate) {
            try {
                if ($candidate->hasTimedOut()) {
                    if ($room = $this->settleTimeout($candidate->code)) {
                        $settled[] = $room;
                    }
                    continue;
                }

                $remaining = $this->secondsUntilTimeout($candidate);
                if ($remaining !== null) {
                    $nextTimeoutIn = $nextTimeoutIn === null ? $remaining : min($nextTimeoutIn, $remaining);
                }
            } catch (\Throwable $e) {
                // One broken room must not take the whole lobby list down.
                report($e);
            }
        }

        // Server clocks (room_timers): settle fallen flags even when no browser is in the room.
        foreach (RoomTimer::running()->get() as $timer) {
            try {
                $left = $timer->remainingMs($timer->turn);
                if ($left > 0) {
                    $seconds = $left / 1000;
                    $nextTimeoutIn = $nextTimeoutIn === null ? $seconds : min($nextTimeoutIn, $seconds);
                } elseif ($room = Room::where('code', $timer->room_code)->first()) {
                    $this->settleClock($room);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Broadcast only after every transaction has committed, so a client reacting to the
        // event always reads the final state.
        foreach ($settled as $room) {
            $this->broadcastRoomUpdate($room);
        }

        return $nextTimeoutIn;
    }

    /**
     * Bring the room's server clock up to date and, if a flag has fallen, record the result
     * (once) and tell everyone watching.
     */
    public function settleClock(Room $room): RoomTimer
    {
        $timer = RoomTimer::syncWith($room);

        if ($timer->timedOut() && is_null($room->result) && ($settled = $this->settleTimeout($room->code))) {
            $this->broadcastRoomUpdate($settled);
        }

        return $timer;
    }

    /**
     * Record a timeout for one room, exactly once, with the same side effects as a result
     * reported by a player (tournament advancement + karma). Without this, a lobby request
     * that wins the race against the players' own updateResult() call would leave the
     * result set but skip those side effects, because updateResult() only runs them while
     * the result is still null.
     *
     * @return Room|null The settled room, or null if it was already finished / not expired.
     */
    private function settleTimeout(string $code): ?Room
    {
        return DB::transaction(function () use ($code) {
            $room = Room::lockForUpdate()->where('code', $code)->first();

            // Re-check under the row lock: concurrent lobby requests or the players'
            // own clients may have finished this room since we loaded it.
            if (!$room || !is_null($room->result)) {
                return null;
            }

            $timer = RoomTimer::where('room_code', $code)->first();

            if ($timer?->timedOut()) {
                $room->update(['result' => $timer->resultCode(), 'modified_at' => now()]);
            } elseif (!$room->hasTimedOut() || !$room->processTimeout()) {
                return null;
            }

            $result = (string) $room->result;
            $this->advanceTournament($room, $result);
            $this->awardMatchKarma(
                $room,
                $result,
                app(AwardMatchPlayedKarmaAction::class),
                app(AwardMatchWinKarmaAction::class)
            );

            return $room;
        });
    }

    /**
     * Seconds until the active player's clock (or per-move limit) runs out.
     * Same maths as Room::hasTimedOut(), expressed as a remaining duration.
     */
    private function secondsUntilTimeout(Room $room): ?float
    {
        if (!in_array($room->active_player, ['red', 'black'], true)) {
            return null;
        }

        $times = $room->getCalculatedTimes();
        $clock = $room->active_player === 'red' ? $times['red_time'] : $times['black_time'];

        return round(max(0.0, min((float) $clock, self::MOVE_TIME_LIMIT - (float) $times['move_elapsed'])), 3);
    }

    /**
     * Push a room's new state to its players and to the lobby table.
     * A broadcast failure (Pusher down / misconfigured) must never fail the HTTP request.
     */
    private function broadcastRoomUpdate(Room $room): void
    {
        try {
            if ($fresh = $room->fresh()) {
                broadcast(new RoomUpdated($fresh));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function quickMatch(): JsonResponse
    {
        dispatch(new QuickMatchJob());
        return response()->json([
            'code' => 1,
            'message' => 'Quick match queued successfully.'
        ]);
    }

    public static function getLatestRoom(Request $request): JsonResponse
    {
        $latestRoom = Room::whereNull('pass')
            ->whereNull('host_id')
            ->whereNull('result')
            ->orderBy('modified_at', 'desc')
            ->offset((int) $request->input('offset'))
            ->first();

        if ($latestRoom) {
            $color = str_contains($latestRoom->fen, ' r ') ? 'red' : (str_contains($latestRoom->fen, ' b ') ? 'black' : null);
            if ($color) return response()->json(['color' => $color, 'room' => $latestRoom]);
        }
        return response()->json(['room' => null]);
    }

    public static function getNewRoom(): JsonResponse
    {
        $firstRoom = Room::where('fen', self::INITIAL_FEN)
            ->whereNull('pass')
            ->whereNull('host_id')
            ->whereNull('result')
            ->orderBy('modified_at', 'desc')
            ->first();

        return response()->json(['room' => $firstRoom]);
    }

    public function create(Request $request): JsonResponse
    {
        $room = Room::firstOrCreate(
            ['code' => $request->input('ma-phong')],
            [
                'fen'              => $request->boolean('is_hidden_pieces') ? self::INITIAL_FEN : $request->input('FEN'),
                'is_hidden_pieces' => $request->boolean('is_hidden_pieces'),
                'moves'         => json_encode([]),
                'host_id'       => $request->input('host_id'),
                'name'          => $request->input('ten-phong'),
                'pass'          => $request->input('pass'),
                'modified_at'   => now(),
                'black_time'    => 600,
                'red_time'      => 600,
                'active_player' => null,
                'last_update'   => null,
            ]
        );

        if (!$room->wasRecentlyCreated) {
            $room->update([
                // A Cờ úp position only changes through moves.
                'fen'         => $room->is_hidden_pieces ? $room->fen : $request->input('FEN'),
                'host_id'     => $request->input('host_id'),
                'name'        => $request->input('ten-phong'),
                'pass'        => $request->input('pass'),
                'modified_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $room->wasRecentlyCreated ? 'Phòng mới đã được tạo và timer reset.' : 'Phòng đã tồn tại, chỉ cập nhật thông tin.',
            'room' => $room,
        ]);
    }

    public function compete(Request $request): void
    {
        // updateOrCreate (not updateOrInsert) so that a Cờ úp room gets its shuffle on save.
        Room::updateOrCreate(
            ['code' => $request->input('ma-phong')],
            [
                'fen' => $request->boolean('is_hidden_pieces') ? self::INITIAL_FEN : $request->input('FEN'),
                'is_hidden_pieces' => $request->boolean('is_hidden_pieces'),
                'moves' => json_encode([]),
                'host_id' => $request->input('host_id'),
                'guest_id' => $request->input('guest_id'),
                'name' => $request->input('ten-phong'),
                'pass' => $request->input('pass'),
                'modified_at' => now(),
            ]
        );
    }

    public function store(Request $request): JsonResponse
    {
        $room = Room::firstOrNew(['code' => $request->input('ma-phong')]);

        // A game begins, and its clocks start, only once both players are in the room.
        if ($room->exists && $room->awaitingPlayers()) {
            return response()->json([
                'success' => false,
                'code' => 'awaiting_players',
                'message' => __('Chưa đủ 2 người chơi, chưa thể đi quân.'),
            ], 409);
        }

        // The server clock has the last word: a move that arrives after the flag fell is refused.
        if ($room->exists && is_null($room->result) && $this->settleClock($room)->timedOut()) {
            return response()->json(['success' => false, 'message' => __('Hết giờ')], 409);
        }

        if ($room->is_hidden_pieces) {
            return $this->storeHiddenMove($request);
        }

        if (!is_null($room->result)) {
            return response()->json(['success' => false, 'message' => __('Game already finished')], 400);
        }

        $room->fen = $request->input('FEN');
        $room->modified_at = now();
        $move = $request->input('move');

        if ($move && Schema::hasColumn('rooms', 'moves')) {
            $moves = !empty($room->moves) ? json_decode($room->moves, true) : [];
            if (is_array($moves) && end($moves) !== $move) {
                $moves[] = $move;
                $room->moves = json_encode($moves);
            }
        }

        $room->save();
        broadcast(new RoomUpdated($room->fresh()));

        return response()->json(['success' => true]);
    }

    /**
     * updateFEN for Cờ úp rooms. The client's FEN is ignored (it cannot know the hidden
     * pieces): the server checks the move, turns the piece over and writes the FEN itself.
     *
     * Input: `move` ("b2e2") with `ply` (moves the client had seen), or a FEN carrying the
     * usual " resign-red" / " resign-black" suffix.
     */
    private function storeHiddenMove(Request $request): JsonResponse
    {
        $room = null;

        $error = DB::transaction(function () use ($request, &$room) {
            $room = Room::lockForUpdate()->where('code', $request->input('ma-phong'))->firstOrFail();

            if (!is_null($room->result) || $room->resignedSide()) {
                return __('Game already finished');
            }

            $game = $room->hiddenGame();

            if (preg_match('/resign-(red|black)$/', (string) $request->input('FEN'), $m)) {
                $room->fen = $game->fen() . ' resign-' . $m[1];
            } else {
                $move = (string) $request->input('move');
                if ((int) $request->input('ply', -1) !== $game->ply() || !$game->apply($move)) {
                    return 'Illegal move';
                }
                $room->fen = $game->fen();
                $room->moves = json_encode([...$room->moveList(), $move]);
            }

            $room->modified_at = now();
            $room->save();

            return null;
        });

        if ($error) {
            return response()->json(['success' => false, 'message' => $error], 409);
        }

        $this->broadcastRoomUpdate($room);

        return response()->json(['success' => true, 'state' => $this->hiddenState($room->fresh())]);
    }

    /** Public position of a Cờ úp room: face-down identities are not included. */
    public function getHiddenState(string $code): JsonResponse
    {
        $room = Room::where('code', $code)->where('is_hidden_pieces', true)->firstOrFail();

        return response()->json($this->hiddenState($room));
    }

    private function hiddenState(Room $room): array
    {
        return $room->hiddenGame()->state() + ['resigned' => $room->resignedSide()];
    }

    /**
     * Heartbeat of a player's browser: "this person sits on this side of the room".
     * Answers whether the game may begin (both seats filled by two different people, or already
     * under way). Seats expire by themselves (Room::SEAT_TTL), so a closed tab frees its seat.
     * Spectators send no side and only read the state.
     */
    public function presence(Request $request, string $code): JsonResponse
    {
        $room = Room::where('code', $code)->firstOrFail();
        $side = $request->input('side');
        $identity = $this->seatIdentity($request);

        if (in_array($side, ['red', 'black'], true) && $identity && is_null($room->result)) {
            if ($request->boolean('leave')) {
                $room->leaveSeat($side, $identity);
            } else {
                $wasFull = $room->bothSeatsFilled();
                $room->occupySeat($side, $identity);
                // The player who got here first is waiting for exactly this moment.
                if (!$wasFull && $room->bothSeatsFilled()) {
                    $this->broadcastRoomUpdate($room);
                }
            }
        }

        return response()->json([
            'ready' => $room->hasStarted() || $room->bothSeatsFilled(),
            'started' => $room->hasStarted(),
            'red' => $room->seatOccupant('red') !== null,
            'black' => $room->seatOccupant('black') !== null,
        ])->header('Cache-Control', 'no-store');
    }

    /** Who is sending the heartbeat: the user id when logged in, else the browser's match session id. */
    private function seatIdentity(Request $request): ?string
    {
        $userId = (int) $request->input('id');
        if ($userId > 0) {
            return 'u:' . $userId;
        }

        $session = Str::limit((string) $request->input('session_id'), 64, '');

        return $session !== '' ? 's:' . $session : null;
    }

    public function join(Request $request): void
    {
        Room::updateOrInsert(
            ['code' => $request->input('ma-phong')],
            ['guest_id' => $request->input('guest_id'), 'modified_at' => now()]
        );
    }

    public function updateElo(Request $request, UpdateRoomEloAction $updateRoomEloAction): JsonResponse
    {
        try {
            return response()->json($updateRoomEloAction->execute($request->input('ma-phong'), $request->input('result')));
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update Elo ratings'], 500);
        }
    }

    public function updateResult(
        Request $request,
        AwardMatchPlayedKarmaAction $playedKarma,
        AwardMatchWinKarmaAction $winKarma
    ): JsonResponse {
        $code = (string) $request->input('ma-phong');
        $result = (string) $request->input('result');
        $auth_id = (int) (auth()->id() ?? $request->input('id'));

        if ($request->has('lang')) app()->setLocale((string) $request->input('lang'));

        // Set only when THIS call recorded the result (not when it was already finished), so the
        // lobby is told exactly once per game and the broadcast can't loop with in-room clients.
        $finishedRoom = null;

        try {
            $response = DB::transaction(function () use ($code, $result, $auth_id, $playedKarma, $winKarma, &$finishedRoom) {
                $room = Room::lockForUpdate()->where('code', $code)->firstOrFail();

                if (!in_array($auth_id, [$room->host_id, $room->guest_id])) {
                    throw new Exception(__('Bạn không có quyền cập nhật ván này.'));
                }

                if (is_null($room->result)) {
                    $room->update(['result' => $result, 'modified_at' => now()]);
                    $this->advanceTournament($room, $result);
                    $this->awardMatchKarma($room, $result, $playedKarma, $winKarma);
                    $finishedRoom = $room;
                }

                $messageKey = $this->getResultMessageKey($auth_id === $room->host_id, $result);
                return response()->json([
                    'success' => __($messageKey),
                    'karma' => $this->getKarmaEarnedForUser($room, $auth_id),
                ]);
            });
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }

        if ($finishedRoom) {
            $this->broadcastRoomUpdate($finishedRoom);
        }

        return $response;
    }

    /**
     * Award karma for a finished match: everyone who was a registered
     * (non-guest) participant gets the "played" karma, and the winner
     * additionally gets the "win" karma. Draws get no win bonus.
     * Safe to call for guest-session matches, since User::find() on a
     * null/non-existent id simply returns null and is skipped.
     */
    private function awardMatchKarma(
        Room $room,
        string $result,
        AwardMatchPlayedKarmaAction $playedKarma,
        AwardMatchWinKarmaAction $winKarma
    ): void {
        $host = $room->host_id ? User::find($room->host_id) : null;
        $guest = $room->guest_id ? User::find($room->guest_id) : null;

        if ($host) {
            $playedKarma->execute($host, $room->id);
        }
        if ($guest) {
            $playedKarma->execute($guest, $room->id);
        }

        if ($result === '1' && $host) {
            $winKarma->execute($host, $room->id);
        } elseif ($result === '-1' && $guest) {
            $winKarma->execute($guest, $room->id);
        }
    }

    /**
     * Karma earned by a specific user for this room's match (both the
     * "played" and, if applicable, "win" awards). Read back from the
     * karma_logs table rather than the in-request award calls, so it's
     * correct even when this HTTP call was the *second* request for the
     * same room (i.e. the opponent's browser calling in after the result
     * was already recorded by the first caller).
     */
    private function getKarmaEarnedForUser(Room $room, ?int $userId): array
    {
        if (!$userId) {
            return [];
        }

        return KarmaLog::where('reference_id', $room->id)
            ->where('user_id', $userId)
            ->whereIn('reason', ['match_played', 'match_win'])
            ->get(['amount', 'reason'])
            ->map(fn ($log) => [
                'amount' => $log->amount,
                'reason' => $log->reason,
                'label' => KarmaLog::reasonLabel($log->reason),
            ])
            ->values()
            ->all();
    }

    private function getResultMessageKey(bool $isHost, string $result): string
    {
        if ($result === '0') return 'Hòa.';
        if ($isHost) return $result === '1' ? 'Chủ phòng thắng. Xin chúc mừng!' : 'Chủ phòng thua! Cố lên nhé!';
        return $result === '-1' ? 'Khách thắng. Xin chúc mừng!' : 'Khách thua! Cố lên nhé!';
    }

    private function advanceTournament(Room $room, string $result): void
    {
        if (!$room->tournament_id || !$room->next_room_code || $result === '0') return;

        $winnerId = ($result === '1') ? $room->host_id : $room->guest_id;
        $winner = User::find($winnerId);

        if ($winner) {
            app(TournamentController::class)->handleTournamentAdvancement($room, $winner);
        }
    }

    public function updateSideResult(
        Request $request,
    ): JsonResponse {
        if ($request->has('lang')) app()->setLocale((string) $request->input('lang'));

        $room = Room::where('code', $request->input('ma-phong'))->first();

        if ($room && is_null($room->result)) {
            $result = (string) $request->input('result');
            $room->update(['result' => $result, 'modified_at' => now()]);
            $this->broadcastRoomUpdate($room);
        }

        $successMessages = [
            'red' => ['-1' => __('Red lost!'), '0' => __('Draw.'), '1' => __('Red won!')],
            'black' => ['-1' => __('Black won!'), '0' => __('Draw.'), '1' => __('Black lost!')],
        ];

        return response()->json([
            'success' => $successMessages[$request->input('side')][$request->input('result')] ?? __('Result recorded.'),
        ]);
    }

    public function show(Room $room, string $code): ?string
    {
        return Room::where('code', $code)->value('fen');
    }

    public function getMoves(Room $room, string $code): JsonResponse
    {
        $moves = Room::where('code', $code)->value('moves');
        $decoded = $moves ? json_decode($moves, true) : [];
        return response()->json(is_array($decoded) ? $decoded : []);
    }

    public function getPass(Room $room, string $code): ?string
    {
        return Room::where('code', $code)->value('pass');
    }

    public function changePass(Request $request): JsonResponse
    {
        $pass = $request->input('pass');

        if (empty($pass)) {
            return response()->json(['message' => __('Password cannot be empty'), 'code' => 0]);
        }

        Room::where('code', $request->input('ma-phong'))->update(['pass' => $pass]);
        return response()->json(['message' => __('Changed password successfully!'), 'code' => 1]);
    }

    public function getEventStream(Room $room, string $code): StreamedResponse
    {
        set_time_limit(0);

        $response = new StreamedResponse(function () use ($code) {
            $lastPayload = null;
            $isTesting = app()->environment('testing');
            $iterations = $isTesting ? 1 : 300;

            for ($i = 0; $i < $iterations; $i++) {
                $r = Room::select('fen', 'modified_at')->where('code', $code)->first();

                if (!$r) {
                    echo "event: close\ndata: {}\n\n";
                    ob_flush(); flush(); break;
                }

                $payload = json_encode(['fen' => $r->fen, 'modified_at' => $r->modified_at]);

                if ($payload !== $lastPayload) {
                    echo "data: {$payload}\n\n";
                    ob_flush(); flush();
                    $lastPayload = $payload;
                }

                if (connection_aborted() || $isTesting) break;
                sleep(1);
            }
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('X-Accel-Buffering', 'no');
        $response->headers->set('Cache-Control', 'no-cache, no-transform');

        return $response;
    }

    /**
     * Core matchmaking logic, shared by guest (session-based) and
     * authenticated (user-based) matchmaking.
     *
     * Guests are paired via host_session/guest_session; logged-in users are
     * paired via host_id/guest_id. Because a guest room never touches the
     * *_id columns and a logged-in room never touches the *_session columns,
     * the two pools never mix automatically - a guest can never be matched
     * into a logged-in user's room and vice versa.
     */
    private function prepareMatchRoom(int|string $identifier, bool $isAuthenticated, bool $hiddenPieces = false): Room
    {
        $initialFen = self::INITIAL_FEN;
        $hostColumn = $isAuthenticated ? 'host_id' : 'host_session';
        $guestColumn = $isAuthenticated ? 'guest_id' : 'guest_session';

        // Normal and Cờ úp players are queued separately (is_hidden_pieces).
        return DB::transaction(function () use ($identifier, $initialFen, $isAuthenticated, $hiddenPieces, $hostColumn, $guestColumn) {
            /*
             * A matchmaking identity (guest session or user id) can belong to
             * exactly one room. Check this before looking for another room so
             * repeated requests from the same browser/user never consume
             * another seat.
             *
             * Do NOT use Room::ongoing() here because a waiting room has only
             * a host and no guest yet, so it is not considered "ongoing" by
             * that scope.
             */
            $currentRoom = Room::whereNull('result')
                ->whereNull('pass')
                ->where('is_hidden_pieces', $hiddenPieces)
                ->where('fen', $initialFen)
                ->where(function ($query) use ($identifier, $hostColumn, $guestColumn) {
                    $query->where($hostColumn, $identifier)
                        ->orWhere($guestColumn, $identifier);
                })
                ->lockForUpdate()
                ->orderByDesc('modified_at')
                ->first();

            if ($currentRoom) {
                return $currentRoom;
            }

            /*
             * Match against the newest room that has exactly ONE player in
             * the same pool (guest or logged-in).
             *
             * This creates the required queueing behaviour:
             *   room A: player 1 + player 2 -> full, never selected again
             *   room B: player 3 waits      -> selected for player 4
             *   room C: player 5 waits      -> selected for player 6
             *
             * Only rooms with the initial FEN participate in this automatic
             * matchmaking pool. A finished/full/in-progress room is ignored.
             */
            $availableRoom = Room::where('fen', $initialFen)
                ->where('is_hidden_pieces', $hiddenPieces)
                ->whereNull('pass')
                ->whereNull('result')
                ->whereNotNull($hostColumn)
                ->whereNull($guestColumn)
                // Keep the two pools apart: a rematch room can mix a user seat with a session seat.
                ->when($isAuthenticated,
                    fn ($query) => $query->whereNull('host_session')->whereNull('guest_session'),
                    fn ($query) => $query->whereNull('host_id')->whereNull('guest_id'))
                ->when($isAuthenticated, fn ($query) => $query->where('host_id', '!=', $identifier))
                ->orderByDesc('modified_at')
                ->lockForUpdate()
                ->first();

            if ($availableRoom) {
                // The row is locked, so concurrent requests cannot take the
                // same second seat and turn this into a 3-player room.
                $availableRoom->update([
                    $guestColumn  => $identifier,
                    'modified_at' => now(),
                ]);

                return $availableRoom->fresh();
            }

            /*
             * No one-player room exists in this pool: create a brand-new
             * waiting room. The creator is always the red/host player; the
             * next identity assigned to this row becomes black/guest.
             */
            return Room::create([
                'code'        => md5(time() . $identifier . uniqid('', true)),
                'fen'         => $initialFen,
                'is_hidden_pieces' => $hiddenPieces,
                'name'        => Haikunator::haikunate(["tokenLength" => 0, "delimiter" => " "]),
                $hostColumn   => $identifier,
                'red_time'    => 600,
                'black_time'  => 600,
                'modified_at' => now(),
            ]);
        });
    }

    /**
     * Kept for the existing anonymous-only endpoints below.
     */
    public function prepareAnonymousRoom(string $sessionId): Room
    {
        return $this->prepareMatchRoom($sessionId, false);
    }

    /**
     * Unified Anonymous Quick Match utilizing App Locale
     */
    public function anonymousQuickMatch(Request $request): JsonResponse
    {
        $sessionId = (string) $request->session()->get('anonymous_match_id', Str::random(32));
        $request->session()->put('anonymous_match_id', $sessionId);

        $room = $this->prepareAnonymousRoom($sessionId);
        $matched = $room && $room->host_session && $room->guest_session;
        $isHost = $room->host_session === $sessionId;

        return response()->json([
            'code' => 1,
            'message' => $matched ? __('Opponent found!') : __('Looking for opponent...'),
            'session_id' => $sessionId,
            'matched' => $matched,
            'room_code' => $room->code,
            'room_name' => $room->name,
            'side' => $matched ? ($isHost ? 'red' : 'black') : null,
            'color' => $matched ? ($isHost ? __('red') : __('black')) : null,
        ]);
    }

    /**
     * Unified Check Anonymous Match Status utilizing App Locale
     */
    public function checkAnonymousMatchStatus(Request $request): JsonResponse
    {
        $sessionId = $request->input('session_id');
        if (!$sessionId) return response()->json(['status' => 'error', 'message' => __('Session ID required.')], 400);

        $room = $this->prepareAnonymousRoom((string) $sessionId);

        if ($room->host_session && $room->guest_session) {
            $isHost = $room->host_session == $sessionId;
            return response()->json([
                'status'    => 'matched',
                'room_code' => $room->code,
                'room_name' => $room->name,
                'side'      => $isHost ? 'red' : 'black',
                'color'     => $isHost ? __('red') : __('black'),
            ]);
        }
        return response()->json(['status' => 'waiting']);
    }

    public function switchTurn(Request $request, string $roomCode): JsonResponse
    {
        $currentPlayer = $request->input('current_player');
        if (!in_array($currentPlayer, ['red', 'black'])) return response()->json(['error' => 'Invalid player'], 422);

        $room = Room::where('code', $roomCode)->firstOrFail();
        $room->switchTurn($currentPlayer);

        $freshRoom = $room->fresh();
        broadcast(new RoomUpdated($freshRoom));

        $times = $freshRoom->getCalculatedTimes();

        return response()->json([
            'success'       => true,
            'red_time'      => $times['red_time'],
            'black_time'    => $times['black_time'],
            'active_player' => $times['active_player'],
            'move_elapsed'  => 0,
            'last_update'   => optional($freshRoom->last_update)->toDateTimeString(),
        ]);
    }

    public function startTimer(string $roomCode, string $player): JsonResponse
    {
        $room = Room::where('code', $roomCode)->first();
        if (!$room) return response()->json(['error' => 'Room not found'], 404);

        if ($room->active_player === "paused:{$player}") {
            $room->active_player = $player;
            $room->save();
            broadcast(new RoomUpdated($room->fresh()));
        }

        return response()->json(['success' => true, 'active_player' => $player]);
    }

    public function getTime(string $roomCode): JsonResponse
    {
        $room = Room::where('code', $roomCode)->firstOrFail();
        $times = $room->getCalculatedTimes();

        return response()->json(array_merge($times, [
            'last_update' => optional($room->last_update)->toDateTimeString(),
        ]));
    }

    public function saveTime(Request $request, string $roomCode): JsonResponse
    {
        $room = Room::where('code', $roomCode)->firstOrFail();

        $room->red_time = max(0, (int) $request->input('red_time', $room->red_time));
        $room->black_time = max(0, (int) $request->input('black_time', $room->black_time));
        $room->last_update = now();
        $room->save();

        return response()->json([
            'success' => true,
            'red_time' => $room->red_time,
            'black_time' => $room->black_time,
            'last_update' => $room->last_update,
        ]);
    }

    public function findMatch(Request $request): JsonResponse
    {
        $user = auth()->user();

        if ($user) {
            return $this->findMatchForUser($user, $request->boolean('is_hidden_pieces'));
        }

        return $this->findMatchForGuest($request);
    }

    /**
     * Match a logged-in user against another logged-in user, using their
     * user id (host_id/guest_id) rather than a browser session.
     */
    private function findMatchForUser($user, bool $hiddenPieces): JsonResponse
    {
        $room = $this->prepareMatchRoom($user->id, true, $hiddenPieces);
        $matched = $room && $room->host_id && $room->guest_id;
        $isHost = (int) $room->host_id === (int) $user->id;

        $opponentId = $matched ? ($isHost ? $room->guest_id : $room->host_id) : null;
        $opponentName = $opponentId ? User::find($opponentId)?->name : null;

        return response()->json([
            'code' => 1,
            'message' => $matched ? __('Đã tìm thấy đối thủ!') : __('Đang tìm trận...'),
            'matched' => $matched,
            'room_code' => $room->code,
            'room_name' => $room->name,
            'side' => $matched ? ($isHost ? 'red' : 'black') : null,
            'opponent_name' => $opponentName,
        ]);
    }

    /**
     * Match a guest against another guest, using their browser session id,
     * exactly as before.
     */
    private function findMatchForGuest(Request $request): JsonResponse
    {
        $sessionId = (string) ($request->input('session_id') ?: $request->session()->get('match_session_id', Str::random(32)));
        $request->session()->put('match_session_id', $sessionId);

        $room = $this->prepareMatchRoom($sessionId, false, $request->boolean('is_hidden_pieces'));
        $matched = $room && $room->host_session && $room->guest_session;
        $isHost = $room->host_session === $sessionId;

        return response()->json([
            'code' => 1,
            'message' => $matched ? __('Đã tìm thấy đối thủ!') : __('Đang tìm trận...'),
            'session_id' => $sessionId,
            'matched' => $matched,
            'room_code' => $room->code,
            'room_name' => $room->name,
            'side' => $matched ? ($isHost ? 'red' : 'black') : null,
        ]);
    }

    public function checkMatchStatus(Request $request): JsonResponse
    {
        $user = auth()->user();

        if ($user) {
            $room = $this->prepareMatchRoom($user->id, true, $request->boolean('is_hidden_pieces'));

            if ($room->host_id && $room->guest_id) {
                $isHost = (int) $room->host_id === (int) $user->id;
                return response()->json([
                    'status'    => 'matched',
                    'room_code' => $room->code,
                    'room_name' => $room->name,
                    'side'      => $isHost ? 'red' : 'black',
                ]);
            }
            return response()->json(['status' => 'waiting']);
        }

        $sessionId = $request->input('session_id');
        if (!$sessionId) return response()->json(['status' => 'error', 'message' => __('Không tìm thấy phiên bản kết nối (Session ID).')], 400);

        $room = $this->prepareMatchRoom((string) $sessionId, false, $request->boolean('is_hidden_pieces'));

        if ($room->host_session && $room->guest_session) {
            $isHost = $room->host_session == $sessionId;
            return response()->json([
                'status'    => 'matched',
                'room_code' => $room->code,
                'room_name' => $room->name,
                'side'      => $isHost ? 'red' : 'black',
            ]);
        }
        return response()->json(['status' => 'waiting']);
    }

    public function startMatch(string $roomCode): JsonResponse
    {
        $room = Room::where('code', $roomCode)->first();

        // Tournament rooms are created as 'waiting'; matchmaking, invite and rematch rooms are
        // created with a null active_player. Both must start the clock once both players are in.
        // Finished rooms never restart. The side to move comes from the FEN, so a reload during a
        // game (or a legacy room) doesn't hand the clock to the wrong colour.
        if ($room && is_null($room->result) && in_array($room->active_player, [null, '', 'waiting'], true)) {
            $room->active_player = str_contains((string) $room->fen, ' b ') ? 'black' : 'red';
            $room->last_update = now();
            $room->modified_at = now();
            $room->save();

            broadcast(new RoomUpdated($room->fresh()));
        }

        return response()->json(['success' => true]);
    }

    /**
     * Get host ID of a room.
     */
    public function getHostId(Request $request): JsonResponse
    {
        $code = $request->input('ma-phong') ?? $request->input('code');
        $hostId = Room::where('code', $code)->value('host_id');

        return response()->json(['host_id' => $hostId]);
    }

    /**
     * Get both host and guest IDs of a room.
     */
    public function getRoomIds(Request $request): JsonResponse
    {
        $code = $request->input('ma-phong') ?? $request->input('code');
        $roomData = Room::select('host_id', 'guest_id')->where('code', $code)->first();

        return response()->json($roomData ? $roomData->toArray() : []);
    }

    /**
     * Check if a room code exists.
     */
    public function hasRoomcode(Request|string|null $request = null): JsonResponse|bool
    {
        // If called directly with a string (e.g., RoomController::hasRoomCode('12345'))
        if (is_string($request)) {
            return Room::where('code', $request)->exists();
        }

        // Resolve current request if called via HTTP route without injected parameter
        $request = $request ?? request();
        $code = $request->input('ma-phong') ?? $request->input('code');

        return response()->json([
            'exists' => Room::where('code', $code)->exists(),
        ]);
    }

    /**
     * Rematch negotiation for a finished, non-tournament match.
     *
     * Works for two kinds of matches:
     *  - registered players (host_id / guest_id), identified by user id
     *  - guests paired through matchmaking (host_session / guest_session),
     *    identified by their browser match session id (`session_id` input),
     *    the same identity the guest matchmaking endpoints already use
     *
     * Players are referred to by the colour they had in the finished room
     * ('red' = host, 'black' = guest), so no identifier is ever broadcast.
     *
     * action=request  : ask the opponent for a rematch (auto-accepts when the
     *                   opponent already asked, so simultaneous clicks work)
     * action=accept   : accept the opponent's pending request
     * action=decline  : decline the pending request / withdraw your own
     *
     * A finished room is immutable (re-entering it as a player is blocked), so
     * accepting creates a NEW room with the same players and swapped colours.
     */
    public function rematch(Request $request, string $code): JsonResponse
    {
        $action = (string) $request->input('action');

        if (!in_array($action, ['request', 'accept', 'decline'], true)) {
            return response()->json(['success' => false, 'message' => 'Invalid action'], 422);
        }

        $cacheKey = "rematch_{$code}";

        // Broadcast only AFTER the transaction has committed, never inside it:
        //  - a failing broadcast (Pusher unreachable / misconfigured) must not turn an otherwise
        //    successful negotiation into a 500, which the client shows as rematchState === 'error';
        //  - ShouldBroadcastNow is a synchronous HTTP call, and doing it inside the transaction would
        //    hold the row lock for its whole duration;
        //  - on 'accepted' the opponent is redirected the moment the event arrives, so the new room
        //    must already be committed by then or the redirect can 404.
        $pending = null;

        try {
            $response = DB::transaction(function () use ($request, $code, $action, $cacheKey, &$pending) {
                $room = Room::lockForUpdate()->where('code', $code)->firstOrFail();

                if ($room->tournament_id) {
                    return response()->json(['success' => false, 'message' => 'Rematch not available'], 409);
                }

                // Which side (colour in the finished room) is the caller? Works for every kind of
                // room: matchmaking (ids or sessions both pre-filled) AND invite-link rooms, whose
                // seats are only identified once somebody asks for a rematch (see resolveRematchSide).
                $mySide = $this->resolveRematchSide(
                    $room,
                    (int) (auth()->id() ?? $request->input('id')),
                    (string) $request->input('session_id'),
                    $request->input('side')
                );

                $state = Cache::get($cacheKey);

                // Already accepted (double click / both sides clicked at once).
                if (is_array($state) && !empty($state['new_code'])) {
                    return response()->json(['success' => true, 'status' => 'accepted', 'new_code' => $state['new_code']]);
                }

                $pendingBy = is_array($state) ? ($state['by'] ?? null) : null;

                if ($action === 'decline') {
                    Cache::forget($cacheKey);
                    $pending = new RematchUpdated($code, $pendingBy === $mySide ? 'cancelled' : 'declined', $mySide);
                    return response()->json(['success' => true, 'status' => 'declined']);
                }

                if ($action === 'request' && ($pendingBy === null || $pendingBy === $mySide)) {
                    Cache::put($cacheKey, ['by' => $mySide], now()->addMinutes(5));
                    $pending = new RematchUpdated($code, 'requested', $mySide);
                    return response()->json(['success' => true, 'status' => 'requested']);
                }

                // The opponent asked and this player accepts (or also requested): create the room.
                // Colours are swapped: the previous guest (black) becomes host (red).
                $attributes = [
                    'code'        => md5(time() . $code . uniqid('', true)),
                    'fen'         => self::INITIAL_FEN,
                    // Same variant; the saving hook deals a new shuffle.
                    'is_hidden_pieces' => $room->is_hidden_pieces,
                    'moves'       => json_encode([]),
                    'name'        => $room->name,
                    'red_time'    => 600,
                    'black_time'  => 600,
                    'modified_at' => now(),
                ];
                // Both seats must be identified (by user id or by session) to build the new room.
                $redKnown   = $room->host_id  || $room->host_session;
                $blackKnown = $room->guest_id || $room->guest_session;
                if (!$redKnown || !$blackKnown) {
                    return response()->json(['success' => false, 'message' => 'Opponent not ready'], 409);
                }

                // Seats are copied per seat, so mixed rooms (a registered host + an anonymous invited
                // guest, or the reverse) work too. Colours swap. No `pass`: both players are already
                // known, so the new room must not prompt for the old password again.
                $attributes += [
                    'host_id'       => $room->guest_id,
                    'host_session'  => $room->guest_session,
                    'guest_id'      => $room->host_id,
                    'guest_session' => $room->host_session,
                ];

                $newRoom = Room::create($attributes);

                Cache::put($cacheKey, ['by' => $pendingBy, 'new_code' => $newRoom->code], now()->addMinutes(5));

                $pending = new RematchUpdated($code, 'accepted', $mySide, $newRoom->code);

                return response()->json(['success' => true, 'status' => 'accepted', 'new_code' => $newRoom->code]);
            });
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Room not found'], 404);
        }

        if ($pending) {
            try {
                broadcast($pending);
            } catch (\Throwable $e) {
                // The caller still gets the correct JSON answer; only the live push to the opponent failed.
                report($e);
            }
        }

        return $response;
    }

    /**
     * Resolve which seat of a finished room the caller owns: 'red' (host), 'black' (guest) or null.
     *
     * Seats can be held by a registered user (host_id / guest_id) or an anonymous browser
     * (host_session / guest_session, the same match session id the matchmaking uses).
     *
     * Invite-link rooms never get those columns filled for anonymous players, so the first
     * rematch call of each player CLAIMS their (still empty) seat. A claim is only accepted when
     *  - the game was actually played (not a fresh room), so nobody can grab a seat of a waiting room
     *    (which would also make it eligible for matchmaking),
     *  - the claimed seat has neither a user nor a session yet (first claim wins),
     *  - the caller does not already own the other seat.
     */
    private function resolveRematchSide(Room $room, int $userId, string $sessionId, mixed $claimSide): ?string
    {
        if ($userId > 0) {
            if ($userId === (int) $room->host_id) return 'red';
            if ($userId === (int) $room->guest_id) return 'black';
        }
        if ($sessionId !== '') {
            if ($room->host_session && hash_equals((string) $room->host_session, $sessionId)) return 'red';
            if ($room->guest_session && hash_equals((string) $room->guest_session, $sessionId)) return 'black';
        }

        if (!in_array($claimSide, ['red', 'black'], true)) return null;
        if ($room->fen === self::INITIAL_FEN && is_null($room->result)) return null;

        $idColumn = $claimSide === 'red' ? 'host_id' : 'guest_id';
        $sessionColumn = $claimSide === 'red' ? 'host_session' : 'guest_session';
        if ($room->{$idColumn} || $room->{$sessionColumn}) return null;

        if ($userId > 0) {
            $room->{$idColumn} = $userId;
        } elseif ($sessionId !== '') {
            $room->{$sessionColumn} = $sessionId;
        } else {
            return null;
        }
        $room->save();

        return $claimSide;
    }

    /**
     * Broadcast WebRTC signaling messages (offers, answers, ICE candidates)
     */
    public function sendSignal(Request $request, string $code): JsonResponse
    {
        $payload = $request->input('payload');
        $senderId = auth()->id() ?? $request->input('sender_id') ?? $request->session()->getId();

        if (empty($payload)) {
            return response()->json(['error' => 'Payload is required'], 422);
        }

        broadcast(new WebRtcSignal($code, $payload, $senderId))->toOthers();

        return response()->json(['success' => true]);
    }
}
