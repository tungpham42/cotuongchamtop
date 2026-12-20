<?php

namespace Tests\Feature;

use App\Events\RematchUpdated;
use App\Events\RoomUpdated;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HiddenPiecesRoomTest extends TestCase
{
    use RefreshDatabase;

    private function createRoom(string $code, bool $hidden): Room
    {
        $this->postJson('/api/createRoom', [
            'ma-phong' => $code,
            'ten-phong' => 'Test',
            'FEN' => Room::INITIAL_FEN,
            'is_hidden_pieces' => $hidden ? 1 : 0,
        ])->assertOk()->assertJsonMissingPath('room.hidden_deal');

        $room = Room::where('code', $code)->firstOrFail();
        // A game only begins once both players are in the room.
        $room->occupySeat('red', 'u:1');
        $room->occupySeat('black', 'u:2');

        return $room;
    }

    private function move(string $code, string $move, int $ply)
    {
        return $this->postJson('/api/updateFEN', [
            'ma-phong' => $code, 'FEN' => 'ignored', 'move' => $move, 'ply' => $ply,
        ]);
    }

    public function test_create_room_deals_only_for_hidden_rooms(): void
    {
        $normal = $this->createRoom('normal', false);
        $hidden = $this->createRoom('hidden', true);

        $this->assertFalse($normal->is_hidden_pieces);
        $this->assertNull($normal->hidden_deal);
        $this->assertTrue($hidden->is_hidden_pieces);
        $this->assertSame(Room::INITIAL_FEN, $hidden->fen);

        $deal = json_decode($hidden->hidden_deal, true);
        foreach (['r', 'b'] as $color) {
            $counts = array_count_values($deal[$color]);
            ksort($counts);
            $this->assertSame(['a' => 2, 'b' => 2, 'c' => 2, 'n' => 2, 'p' => 5, 'r' => 2], $counts);
        }
        $this->assertArrayNotHasKey('hidden_deal', $hidden->toArray());
    }

    public function test_state_hides_face_down_identities(): void
    {
        $this->createRoom('hidden', true);

        $state = $this->getJson('/api/room/hidden/hidden-state')->assertOk()->json();

        // Whatever the shuffle was, an untouched board shows only the starting squares.
        $this->assertSame('R?', $state['board'][0]);
        $this->assertSame('C?', $state['board'][19]);
        $this->assertSame('K', $state['board'][4]);
        $this->assertSame(0, $state['ply']);
        $this->assertArrayNotHasKey('hidden_deal', $state);
    }

    public function test_server_applies_a_move_and_reveals_the_dealt_piece(): void
    {
        Event::fake([RoomUpdated::class]);
        $room = $this->createRoom('hidden', true);
        // b2 is the 10th face-down starting square of Red (a0..i0 without the general = 0..7, then b2, h2).
        $identity = json_decode($room->hidden_deal, true)['r'][8];

        $res = $this->move('hidden', 'b2e2', 0)->assertOk()->assertJson(['success' => true]);

        $this->assertSame($identity, $res->json('state.history.0.revealed'));
        $this->assertSame(1, $res->json('state.ply'));
        $room->refresh();
        $this->assertSame(['b2e2'], $room->moveList());
        $this->assertStringContainsString(' b ', $room->fen);
        Event::assertDispatched(RoomUpdated::class, fn ($e) => !array_key_exists('hidden_deal', $e->room->toArray()));
    }

    public function test_server_rejects_illegal_stale_and_raw_fen_updates(): void
    {
        $room = $this->createRoom('hidden', true);

        $this->move('hidden', 'a0a5', 0)->assertStatus(409);  // blocked
        $this->move('hidden', 'b7e7', 0)->assertStatus(409);  // not Black's turn
        $this->move('hidden', 'b2e2', 3)->assertStatus(409);  // client out of date
        $this->postJson('/api/updateFEN', ['ma-phong' => 'hidden', 'FEN' => '9/9/9/9/9/9/9/9/9/9 b'])
            ->assertStatus(409);

        $this->assertSame(Room::INITIAL_FEN, $room->refresh()->fen);
        $this->assertSame([], $room->moveList());
    }

    public function test_resigning_ends_the_game(): void
    {
        $room = $this->createRoom('hidden', true);

        $this->postJson('/api/updateFEN', ['ma-phong' => 'hidden', 'FEN' => Room::INITIAL_FEN . ' resign-red'])
            ->assertOk()->assertJsonPath('state.resigned', 'red');

        $this->assertSame('red', $room->refresh()->resignedSide());
        $this->move('hidden', 'b2e2', 0)->assertStatus(409);
    }

    public function test_hidden_state_is_not_served_for_normal_rooms(): void
    {
        $this->createRoom('normal', false);

        $this->getJson('/api/room/normal/hidden-state')->assertNotFound();
    }

    public function test_matchmaking_keeps_the_two_variants_apart(): void
    {
        $find = fn (string $session, int $hidden) => $this->postJson(route('match.find'), [
            'session_id' => $session, 'is_hidden_pieces' => $hidden,
        ])->assertOk()->json();

        $coup = $find('session-a', 1);
        $normal = $find('session-b', 0);
        $this->assertNotSame($coup['room_code'], $normal['room_code']);
        $this->assertFalse($normal['matched']);

        $second = $find('session-c', 1);
        $this->assertSame($coup['room_code'], $second['room_code']);
        $this->assertTrue($second['matched']);
        $this->assertTrue(Room::where('code', $coup['room_code'])->firstOrFail()->is_hidden_pieces);
    }

    public function test_compete_and_rematch_keep_the_variant_with_a_new_shuffle(): void
    {
        Event::fake([RematchUpdated::class]);
        $host = User::factory()->create();
        $guest = User::factory()->create();

        $this->post('/api/compete', [
            'ma-phong' => 'duel', 'ten-phong' => 'Duel', 'FEN' => Room::INITIAL_FEN,
            'host_id' => $host->id, 'guest_id' => $guest->id, 'is_hidden_pieces' => 1,
        ])->assertOk();

        $room = Room::where('code', 'duel')->firstOrFail();
        $this->assertTrue($room->is_hidden_pieces);
        $this->assertNotNull($room->hidden_deal);
        $room->update(['result' => '1']);

        $this->postJson('/api/room/duel/rematch', ['action' => 'request', 'id' => $host->id])->assertOk();
        $code = $this->postJson('/api/room/duel/rematch', ['action' => 'accept', 'id' => $guest->id])
            ->assertOk()->json('new_code');

        $next = Room::where('code', $code)->firstOrFail();
        $this->assertTrue($next->is_hidden_pieces);
        $this->assertNotNull($next->hidden_deal);
    }

    public function test_lobby_and_room_pages_never_leak_the_shuffle(): void
    {
        // The shared view composer reads `sessions`, which no migration in this repo creates.
        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->text('payload')->nullable();
                $table->integer('last_activity')->nullable();
            });
        }

        $room = $this->createRoom('hidden', true);

        $this->getJson('/rooms/en', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('data-coup=', false)
            ->assertJsonMissingPath('data.0.hidden_deal')
            ->assertJsonMissingPath('data.0.moves');

        foreach (['room.red', 'room.black', 'room.watch'] as $page) {
            $this->get(room_url($page, $room, 'en'))
                ->assertOk()
                ->assertSee('CoUpRoom.createGame', false)
                ->assertDontSee('hidden_deal');
        }

        $this->createRoom('normal', false);
        $this->get(localized_url('room.red', ['code' => 'normal'], 'en'))
            ->assertOk()
            ->assertSee('new Xiangqi()', false)
            ->assertDontSee('coup-room.js', false);
    }

    public function test_room_urls_are_prefixed_only_for_hidden_rooms(): void
    {
        $hidden = $this->createRoom('hidden', true);
        $normal = $this->createRoom('normal', false);

        $this->assertSame('/co-up/phong/hidden', parse_url(room_url('room.host', $hidden, 'vi'), PHP_URL_PATH));
        $this->assertSame('/hidden-xiangqi/room/hidden/red', parse_url(room_url('room.red', $hidden, 'en'), PHP_URL_PATH));
        $this->assertSame('/room/normal/red', parse_url(room_url('room.red', $normal, 'en'), PHP_URL_PATH));

        $this->get('/room/hidden/watch?x=1')->assertRedirect('/hidden-xiangqi/room/hidden/watch?x=1');
        $this->get('/hidden-xiangqi/room/normal/watch')->assertRedirect('/room/normal/watch');
        $this->post('/phong/hidden/theo-doi')->assertStatus(307)->assertRedirect('/co-up/phong/hidden/theo-doi');
    }
}
