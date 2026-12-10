<?php

namespace App\Http\Controllers;

use App\Actions\User\AwardMatchPlayedKarmaAction;
use App\Actions\User\AwardMatchWinKarmaAction;
use App\Events\RoomUpdated;
use App\Models\CoupGame;
use App\Models\Room;
use App\Models\User;
use App\Support\CoUp\CoUpEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Online Cờ úp (揭棋) rooms.
 *
 * The server is authoritative: the deal (what each face-down piece really is) lives only in
 * `coup_games.state`. Browsers get CoUpEngine::publicState(), in which a face-down piece is
 * written as the piece it moves like. Players never learn a piece's identity before it is
 * turned over, exactly as at a real table, and a modified client cannot peek or cheat.
 *
 * Rooms are ordinary `rooms` rows (host = Red, guest = Black), so the lobby, join flow,
 * clocks, karma and the room page routes keep working. A room is a Cờ úp room iff a
 * coup_games row exists for its code.
 */
class CoupRoomController extends Controller
{
    private const MOVE_TIME_LIMIT = 120; // mirrors RoomController::MOVE_TIME_LIMIT

    /** POST /api/coup/rooms {name} -> {code}. The creator is the host and plays Red. */
    public function create(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => __('Vui lòng đăng nhập để chơi trực tuyến.')], 401);
        }

        $name = trim((string) $request->input('name'));
        if ($name === '') {
            return response()->json(['message' => __('Vui lòng đặt tên cho phòng!')], 422);
        }
        $name = Str::limit($name, 32, '');

        $code = null;
        for ($i = 0; $i < 5; $i++) {
            $candidate = Str::lower(Str::random(8));
            if (!Room::where('code', $candidate)->exists()) { $code = $candidate; break; }
        }
        if ($code === null) {
            return response()->json(['message' => __('Mã phòng bị trùng, vui lòng thử lại.')], 409);
        }

        $engine = CoUpEngine::deal();

        DB::transaction(function () use ($code, $name, $user, $engine) {
            Room::create([
                'code'          => $code,
                'fen'           => $engine->fen(),   // role-based FEN: leaks nothing
                'moves'         => json_encode([]),
                'host_id'       => $user->id,
                'name'          => $name,
                'pass'          => '',
                'modified_at'   => now(),
                'black_time'    => 600,
                'red_time'      => 600,
                'active_player' => null,
                'last_update'   => null,
            ]);
            CoupGame::create([
                'room_code' => $code,
                'state'     => json_encode($engine->toArray()),
                'version'   => 1,
            ]);
        });

        return response()->json(['code' => $code]);
    }

    /** GET /api/coup/rooms/{code}/state?since={etag}. Open to players and spectators. */
    public function state(Request $request, string $code): JsonResponse
    {
        [$room, $game] = $this->load($code);

        // Start the clock once both players are in, and settle a clock that has run out
        // (the lobby sweep does this too, but a room page shouldn't wait for it).
        $roomController = app(RoomController::class);
        if (is_null($room->result) && $room->guest_id) {
            if (in_array($room->active_player, [null, '', 'waiting'], true)) {
                $roomController->startMatch($code);
                $room = $room->fresh();
            } elseif (in_array($room->active_player, ['red', 'black'], true) && $room->hasTimedOut()) {
                $roomController->settleExpiredRoom($code);
                $room = $room->fresh();
            }
        }

        $payload = $this->payload($room, $game, $request->user()?->id);

        if ($request->query('since') === $payload['etag']) {
            return response()->json(['changed' => false, 'etag' => $payload['etag'], 'version' => $payload['version'], 'clock' => $payload['clock']]);
        }
        return response()->json($payload);
    }

    /** POST /api/coup/rooms/{code}/move {from, to, version?} */
    public function move(Request $request, string $code): JsonResponse
    {
        $user = $request->user();
        if (!$user) return response()->json(['message' => __('Vui lòng đăng nhập để chơi trực tuyến.')], 401);

        $data = $request->validate([
            'from'    => ['required', 'regex:/^[a-i][0-9]$/'],
            'to'      => ['required', 'regex:/^[a-i][0-9]$/'],
            'version' => ['nullable', 'integer'],
        ]);

        $out = DB::transaction(function () use ($code, $user, $data) {
            $room = Room::where('code', $code)->lockForUpdate()->first();
            $game = CoupGame::where('room_code', $code)->lockForUpdate()->first();
            if (!$room || !$game) return ['error' => 'not_found', 'status' => 404];

            $side = $this->sideOf($room, $user->id);
            if (!$side)                       return ['error' => 'not_a_player', 'status' => 403];
            if (!is_null($room->result))      return ['error' => 'finished', 'status' => 409];
            if (!$room->guest_id)             return ['error' => 'waiting_for_opponent', 'status' => 409];
            if (isset($data['version']) && (int) $data['version'] !== $game->version) {
                return ['error' => 'stale', 'status' => 409];
            }

            $engine = CoUpEngine::fromArray(json_decode($game->state, true));
            if ($engine->turn() !== $side)    return ['error' => 'not_your_turn', 'status' => 409];

            $record = $engine->move($data['from'], $data['to']);
            if (!$record)                     return ['error' => 'illegal_move', 'status' => 422];

            $game->state = json_encode($engine->toArray());
            $game->version = $game->version + 1;
            $game->save();

            $moves = json_decode($room->moves ?: '[]', true);
            $moves = is_array($moves) ? $moves : [];
            $moves[] = $data['from'] . '-' . $data['to'];
            $room->fen = $engine->fen();
            $room->moves = json_encode($moves);
            $room->modified_at = now();
            $room->save();

            return ['ok' => true, 'side' => $side, 'over' => $engine->roomResult(), 'record' => $record];
        });

        if (isset($out['error'])) return $this->fail($out['error'], $out['status']);

        // Clock: same call the standard room page makes after every move.
        $room = Room::where('code', $code)->first();
        if ($out['over'] === null && $room) {
            $room->switchTurn($out['side'] === 'r' ? 'red' : 'black');
        }
        if ($out['over'] !== null) {
            $this->recordResult($code, $out['over'], $user->id);
        }
        $this->broadcast($code);

        [$room, $game] = $this->load($code);
        return response()->json($this->payload($room, $game, $user->id) + ['move' => $out['record']]);
    }

    /** POST /api/coup/rooms/{code}/resign */
    public function resign(Request $request, string $code): JsonResponse
    {
        $user = $request->user();
        if (!$user) return response()->json(['message' => __('Vui lòng đăng nhập để chơi trực tuyến.')], 401);

        $out = DB::transaction(function () use ($code, $user) {
            $room = Room::where('code', $code)->lockForUpdate()->first();
            $game = CoupGame::where('room_code', $code)->lockForUpdate()->first();
            if (!$room || !$game) return ['error' => 'not_found', 'status' => 404];

            $side = $this->sideOf($room, $user->id);
            if (!$side)                  return ['error' => 'not_a_player', 'status' => 403];
            if (!is_null($room->result)) return ['error' => 'finished', 'status' => 409];
            if (!$room->guest_id)        return ['error' => 'waiting_for_opponent', 'status' => 409];

            $engine = CoUpEngine::fromArray(json_decode($game->state, true));
            if (!$engine->resign($side)) return ['error' => 'finished', 'status' => 409];

            $game->state = json_encode($engine->toArray());
            $game->version = $game->version + 1;
            $game->save();

            return ['ok' => true, 'over' => $engine->roomResult()];
        });

        if (isset($out['error'])) return $this->fail($out['error'], $out['status']);

        $this->recordResult($code, $out['over'], $user->id);
        $this->broadcast($code);

        [$room, $game] = $this->load($code);
        return response()->json($this->payload($room, $game, $user->id));
    }

    // ------------------------------------------------------------------ helpers
    /** @return array{0:Room,1:CoupGame} */
    private function load(string $code): array
    {
        $room = Room::where('code', $code)->firstOrFail();
        $game = CoupGame::where('room_code', $code)->firstOrFail();
        return [$room, $game];
    }

    private function sideOf(Room $room, ?int $userId): ?string
    {
        if (!$userId) return null;
        if ((int) $room->host_id === $userId) return CoUpEngine::RED;
        if ($room->guest_id && (int) $room->guest_id === $userId) return CoUpEngine::BLACK;
        return null;
    }

    /** Everything a browser may know. Never includes CoupGame::$state. */
    private function payload(Room $room, CoupGame $game, ?int $viewerId): array
    {
        $engine = CoUpEngine::fromArray(json_decode($game->state, true));

        // A result the engine doesn't know about (clock ran out) comes from the room row.
        $roomResult = null;
        if (!is_null($room->result) && $engine->result() === null) {
            $roomResult = match ((string) $room->result) {
                '1'  => ['winner' => 'r', 'reason' => 'timeout'],
                '-1' => ['winner' => 'b', 'reason' => 'timeout'],
                default => ['winner' => null, 'reason' => 'draw'],
            };
        }

        $clock = null;
        try {
            $t = $room->getCalculatedTimes();
            $clock = [
                'active'     => $t['active_player'] ?? $room->active_player,
                'red_time'   => (float) ($t['red_time'] ?? $room->red_time),
                'black_time' => (float) ($t['black_time'] ?? $room->black_time),
                'move_left'  => max(0.0, self::MOVE_TIME_LIMIT - (float) ($t['move_elapsed'] ?? 0)),
            ];
        } catch (\Throwable $e) {
            report($e);
        }

        return [
            'etag'    => $game->version . '.' . ($room->guest_id ? 1 : 0) . '.' . ($room->result ?? 'x') . '.' . ($room->active_player ?? 'n'),
            'version' => $game->version,
            'started' => (bool) $room->guest_id,
            'you'     => $this->sideOf($room, $viewerId),
            'players' => [
                'r' => $room->host_id ? User::whereKey($room->host_id)->value('name') : null,
                'b' => $room->guest_id ? User::whereKey($room->guest_id)->value('name') : null,
            ],
            'clock'   => $clock,
            'state'   => $engine->publicState($roomResult),
        ];
    }

    /** Records the result exactly like a player's own updateResult call (karma, tournaments, lobby broadcast). */
    private function recordResult(string $code, string $result, int $actorId): void
    {
        $req = Request::create('/api/updateResult', 'POST', [
            'ma-phong' => $code,
            'result'   => $result,
            'id'       => $actorId,
            'lang'     => app()->getLocale(),
        ]);
        app(RoomController::class)->updateResult(
            $req,
            app(AwardMatchPlayedKarmaAction::class),
            app(AwardMatchWinKarmaAction::class)
        );
    }

    private function broadcast(string $code): void
    {
        try {
            if ($room = Room::where('code', $code)->first()) {
                broadcast(new RoomUpdated($room));
            }
        } catch (\Throwable $e) {
            report($e); // Pusher down must never fail a move
        }
    }

    private function fail(string $error, int $status): JsonResponse
    {
        $messages = [
            'not_found'            => __('Không tìm thấy phòng.'),
            'not_a_player'         => __('Bạn không phải người chơi trong phòng này.'),
            'finished'             => __('Trận đấu đã kết thúc.'),
            'waiting_for_opponent' => __('Đang chờ đối thủ vào phòng…'),
            'stale'                => __('Bàn cờ đã thay đổi, đang đồng bộ lại.'),
            'not_your_turn'        => __('Chưa đến lượt bạn.'),
            'illegal_move'         => __('Nước đi không hợp lệ.'),
        ];
        return response()->json(['error' => $error, 'message' => $messages[$error] ?? $error], $status);
    }
}
