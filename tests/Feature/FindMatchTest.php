<?php

namespace Tests\Feature;

use App\Events\RoomUpdated;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/** "Find match" joins a "Not started" room where a player is waiting. */
class FindMatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([RoomUpdated::class]);
        $this->freezeTime();
    }

    private function room(string $code, array $attributes = []): Room
    {
        return Room::create($attributes + [
            'code' => $code, 'name' => $code, 'fen' => Room::INITIAL_FEN,
            'moves' => json_encode([]), 'modified_at' => now()->subHour(),
        ]);
    }

    private function sit(string $code, string $side, string $session): void
    {
        $this->postJson("/api/room/{$code}/presence", ['side' => $side, 'session_id' => $session])->assertOk();
    }

    private function find(string $session)
    {
        return $this->postJson(route('match.find'), ['session_id' => $session])->assertOk();
    }

    public function test_a_guest_joins_the_player_waiting_in_a_lobby_room(): void
    {
        $this->room('lobby');
        $this->sit('lobby', 'red', 'waiter');

        $this->find('joiner')->assertJson(['room_code' => 'lobby', 'side' => 'black', 'matched' => true]);

        $room = Room::where('code', 'lobby')->firstOrFail();
        $this->assertSame('waiter', $room->host_session);
        $this->assertSame('joiner', $room->guest_session);
        $this->assertTrue($room->bothSeatsFilled());
        Event::assertDispatched(RoomUpdated::class);
    }

    public function test_the_joiner_takes_red_when_the_waiting_player_is_black(): void
    {
        $this->room('lobby');
        $this->sit('lobby', 'black', 'waiter');

        $this->find('joiner')->assertJson(['room_code' => 'lobby', 'side' => 'red', 'matched' => true]);
    }

    public function test_rooms_without_a_waiting_player_are_ignored(): void
    {
        $this->room('empty', ['modified_at' => now()]);
        $this->room('locked', ['pass' => 'secret']);
        $this->sit('locked', 'red', 'waiter');
        $this->room('done', ['result' => '1', 'modified_at' => now()]);
        Room::where('code', 'done')->first()->occupySeat('red', 's:other');

        $response = $this->find('joiner')->assertJson(['matched' => false, 'side' => 'red']);

        $this->assertNotContains($response->json('room_code'), ['empty', 'locked', 'done']);
    }

    public function test_two_searching_players_meet_and_a_third_waits(): void
    {
        $first = $this->find('a')->json('room_code');
        $this->assertSame($first, $this->find('a')->json('room_code'));
        $this->find('b')->assertJson(['room_code' => $first, 'side' => 'black', 'matched' => true]);
        $this->assertNotSame($first, $this->find('c')->json('room_code'));
    }

    public function test_a_player_who_left_is_replaced(): void
    {
        $code = $this->find('a')->json('room_code');
        $this->find('b');
        $this->travel(Room::SEAT_TTL + 1)->seconds();
        $this->sit($code, 'red', 'a');

        $this->find('c')->assertJson(['room_code' => $code, 'side' => 'black', 'matched' => true]);
    }

    public function test_a_logged_in_player_joins_a_waiting_ranked_room(): void
    {
        $host = User::factory()->create();
        $joiner = User::factory()->create();
        $this->room('ranked', ['host_id' => $host->id]);
        $this->postJson('/api/room/ranked/presence', ['side' => 'red', 'id' => $host->id])->assertOk();

        $this->actingAs($joiner)->postJson(route('match.find'))
            ->assertOk()->assertJson(['room_code' => 'ranked', 'side' => 'black', 'matched' => true]);

        $this->assertEquals($joiner->id, Room::where('code', 'ranked')->value('guest_id'));
    }
}
