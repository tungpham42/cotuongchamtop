<?php

namespace Tests\Feature;

use App\Events\RoomUpdated;
use App\Models\Room;
use App\Models\RoomTimer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RoomTimerSyncTest extends TestCase
{
    use RefreshDatabase;

    private const RED_MOVED = 'rnbakabnr/9/1c5c1/p1p1p1p1p/9/9/P1P1P1P1P/1C2C4/9/RNBAKABNR b - - 1 1';
    private const BLACK_MOVED = 'rnbakab1r/9/1c4nc1/p1p1p1p1p/9/9/P1P1P1P1P/1C2C4/9/RNBAKABNR r - - 2 2';

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([RoomUpdated::class]);
        $this->freezeTime();
        $room = Room::create([
            'code' => 'clock', 'name' => 'Clock', 'fen' => Room::INITIAL_FEN,
            'moves' => json_encode([]), 'modified_at' => now(),
        ]);
        // A game only begins once both players are in the room.
        $room->occupySeat('red', 'u:1');
        $room->occupySeat('black', 'u:2');
    }

    private function timer()
    {
        return $this->getJson('/api/room/clock/timer')->assertOk();
    }

    private function move(string $fen, string $move)
    {
        return $this->postJson('/api/updateFEN', ['ma-phong' => 'clock', 'FEN' => $fen, 'move' => $move]);
    }

    public function test_clocks_are_frozen_until_the_first_move(): void
    {
        $this->timer()->assertJson(['red_ms' => 900000, 'black_ms' => 900000, 'turn' => null, 'over' => false]);
        $this->travel(60)->seconds();
        $this->timer()->assertJson(['red_ms' => 900000, 'black_ms' => 900000, 'turn' => null]);
    }

    public function test_moves_charge_the_mover_and_every_read_agrees(): void
    {
        $this->move(self::RED_MOVED, 'h2e2')->assertOk();
        $this->travel(30)->seconds();
        $this->timer()->assertJson(['red_ms' => 900000, 'black_ms' => 870000, 'turn' => 'black']);

        $this->move(self::BLACK_MOVED, 'h9g7')->assertOk();
        $this->travel(5500)->milliseconds();
        $this->timer()->assertJson(['red_ms' => 894500, 'black_ms' => 870000, 'turn' => 'red']);
        $this->timer()->assertJson(['red_ms' => 894500, 'black_ms' => 870000, 'turn' => 'red']);

        $this->assertDatabaseHas('room_timers', ['room_code' => 'clock', 'black_ms' => 870000, 'turn' => 'red']);
        $this->assertDatabaseHas('rooms', ['code' => 'clock', 'black_time' => 870]);
    }

    public function test_a_fallen_flag_is_recorded_once(): void
    {
        $this->move(self::RED_MOVED, 'h2e2');
        $this->travel(901)->seconds();

        $this->timer()->assertJson(['black_ms' => 0, 'over' => true, 'result' => 'red', 'turn' => null]);
        $this->assertSame('1', (string) Room::where('code', 'clock')->value('result'));
        $this->travel(1)->hours();
        $this->timer()->assertJson(['red_ms' => 900000, 'black_ms' => 0, 'result' => 'red']);
    }

    public function test_a_move_after_the_flag_fell_is_refused(): void
    {
        $this->move(self::RED_MOVED, 'h2e2');
        $this->travel(901)->seconds();

        $this->move(self::BLACK_MOVED, 'h9g7')->assertStatus(409);

        $room = Room::where('code', 'clock')->first();
        $this->assertSame(self::RED_MOVED, $room->fen);
        $this->assertSame('1', (string) $room->result);
    }

    public function test_a_result_or_resignation_stops_the_clocks(): void
    {
        $this->move(self::RED_MOVED, 'h2e2');
        $this->travel(10)->seconds();
        $this->postJson('/api/updateFEN', ['ma-phong' => 'clock', 'FEN' => self::RED_MOVED . ' resign-black'])->assertOk();
        $this->travel(1)->hours();

        $this->timer()->assertJson(['red_ms' => 900000, 'black_ms' => 890000, 'over' => true, 'result' => null]);
    }

    public function test_the_cron_command_settles_rooms_nobody_is_watching(): void
    {
        $this->move(self::RED_MOVED, 'h2e2');
        $this->travel(901)->seconds();

        $this->artisan('update:rooms')->assertSuccessful();

        $this->assertSame('1', (string) Room::where('code', 'clock')->value('result'));
        $this->assertTrue(RoomTimer::where('room_code', 'clock')->first()->over);
    }

    public function test_cleaning_up_and_missing_rooms(): void
    {
        $this->getJson('/api/room/nope/timer')->assertNotFound();
        $this->timer();
        Room::where('code', 'clock')->first()->delete();
        $this->assertDatabaseMissing('room_timers', ['room_code' => 'clock']);
    }
}
