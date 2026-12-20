<?php

namespace Tests\Feature;

use App\Events\RoomUpdated;
use App\Models\Room;
use App\Models\RoomTimer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/** A game begins, and its clocks start, only once two players are in the room. */
class RoomPresenceGateTest extends TestCase
{
    use RefreshDatabase;

    private const RED_MOVED = 'rnbakabnr/9/1c5c1/p1p1p1p1p/9/9/P1P1P1P1P/1C2C4/9/RNBAKABNR b - - 1 1';

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([RoomUpdated::class]);
        $this->freezeTime();
        Room::create([
            'code' => 'duo', 'name' => 'Duo', 'fen' => Room::INITIAL_FEN,
            'moves' => json_encode([]), 'modified_at' => now(),
        ]);
    }

    private function sit(string $side, ?string $who = null)
    {
        return $this->postJson('/api/room/duo/presence', ['side' => $side] + ($who ? ['session_id' => $who] : ['id' => $side === 'red' ? 1 : 2]));
    }

    private function move()
    {
        return $this->postJson('/api/updateFEN', ['ma-phong' => 'duo', 'FEN' => self::RED_MOVED, 'move' => 'h2e2']);
    }

    public function test_the_first_move_is_refused_while_a_player_is_missing(): void
    {
        $this->move()->assertStatus(409)->assertJson(['success' => false, 'code' => 'awaiting_players']);

        $this->sit('red')->assertOk()->assertJson(['ready' => false, 'red' => true, 'black' => false]);
        $this->move()->assertStatus(409);

        $room = Room::where('code', 'duo')->first();
        $this->assertSame(Room::INITIAL_FEN, $room->fen);
        $this->assertSame([], $room->moveList());
    }

    public function test_no_clock_runs_while_a_player_is_missing(): void
    {
        $this->sit('red');
        $this->move()->assertStatus(409);
        $this->travel(120)->seconds();

        $this->getJson('/api/room/duo/timer')
            ->assertOk()
            ->assertJson(['red_ms' => 900000, 'black_ms' => 900000, 'turn' => null, 'over' => false]);
    }

    public function test_the_first_move_starts_the_clock_once_both_players_are_in(): void
    {
        $this->sit('red')->assertJson(['ready' => false]);
        $this->sit('black')->assertJson(['ready' => true, 'red' => true, 'black' => true]);

        $this->move()->assertOk();
        $this->travel(10)->seconds();

        $this->getJson('/api/room/duo/timer')->assertJson(['turn' => 'black', 'red_ms' => 900000, 'black_ms' => 890000]);
    }

    public function test_the_second_player_arriving_is_broadcast_to_the_room(): void
    {
        $this->sit('red');
        Event::assertNotDispatched(RoomUpdated::class);

        $this->sit('black');
        Event::assertDispatchedTimes(RoomUpdated::class, 1);

        // Heartbeats of a full room are silent.
        $this->sit('black');
        Event::assertDispatchedTimes(RoomUpdated::class, 1);
    }

    public function test_one_person_cannot_fill_both_seats(): void
    {
        $this->postJson('/api/room/duo/presence', ['side' => 'red', 'id' => 7])->assertJson(['ready' => false]);
        $this->postJson('/api/room/duo/presence', ['side' => 'black', 'id' => 7])->assertJson(['ready' => false]);

        $this->move()->assertStatus(409);
    }

    public function test_anonymous_players_are_told_apart_by_their_session(): void
    {
        $this->sit('red', 'aaa');
        $this->sit('black', 'bbb')->assertJson(['ready' => true]);

        $this->move()->assertOk();
    }

    public function test_a_seat_is_freed_when_its_player_leaves_or_goes_silent(): void
    {
        $this->sit('red');
        $this->sit('black')->assertJson(['ready' => true]);

        $this->postJson('/api/room/duo/presence', ['side' => 'black', 'id' => 2, 'leave' => 1])
            ->assertJson(['ready' => false, 'black' => false]);

        $this->sit('black')->assertJson(['ready' => true]);
        $this->travel(Room::SEAT_TTL + 1)->seconds();
        $this->postJson('/api/room/duo/presence', [])->assertJson(['ready' => false, 'red' => false, 'black' => false]);
    }

    public function test_a_game_under_way_never_waits_for_the_seats_again(): void
    {
        $room = Room::where('code', 'duo')->first();
        $room->occupySeat('red', 'u:1');
        $room->occupySeat('black', 'u:2');
        $this->move()->assertOk();

        // Both heartbeats stop (tabs in the background, a dropped connection): the game goes on.
        $this->travel(Room::SEAT_TTL + 1)->seconds();
        $this->postJson('/api/room/duo/presence', [])->assertJson(['ready' => true, 'started' => true]);
        $this->assertTrue(RoomTimer::where('room_code', 'duo')->value('turn') === 'black');
    }

    public function test_a_finished_room_does_not_take_new_seats(): void
    {
        Room::where('code', 'duo')->update(['result' => '1']);

        $this->sit('red')->assertOk()->assertJson(['red' => false]);
    }
}
