<?php

namespace Tests\Feature;

use App\Actions\Room\GetRoomQueriesAction;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomVariantTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_lists_are_split_by_variant(): void
    {
        [$me, $other] = User::factory()->count(2)->create();
        foreach ([['n-live', false, null, $me], ['c-live', true, null, $me], ['n-done', false, '1', $me],
                  ['c-done', true, '0', $me], ['c-other', true, null, $other]] as [$code, $hidden, $result, $host]) {
            Room::create(['code' => $code, 'fen' => Room::INITIAL_FEN, 'is_hidden_pieces' => $hidden,
                'result' => $result, 'host_id' => $host->id, 'modified_at' => now()]);
        }
        $q = new GetRoomQueriesAction();
        $codes = fn($page) => collect($page->items())->pluck('code')->sort()->values()->all();

        $this->assertSame(['n-live'], $codes($q->getPlayingRooms()));
        $this->assertSame(['c-live', 'c-other'], $codes($q->getPlayingRooms(true)));
        $this->assertSame(['n-done'], $codes($q->getPlayedRooms()));
        $this->assertSame(['c-done'], $codes($q->getPlayedRooms(true)));
        $this->assertSame(['n-done', 'n-live'], $codes($q->getPlayerRooms($me->id)));
        $this->assertSame(['c-done', 'c-live'], $codes($q->getPlayerRooms($me->id, true)));
    }
}
