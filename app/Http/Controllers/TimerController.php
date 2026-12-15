<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\JsonResponse;

class TimerController extends Controller
{
    /**
     * The clocks of one room, as of now. Read-only for the browser: there is deliberately no
     * endpoint that lets a client set a time. Reading a clock whose flag has fallen records
     * the result of the game.
     */
    public function show(string $code, RoomController $rooms): JsonResponse
    {
        $room = Room::where('code', $code)->firstOrFail();

        return response()
            ->json($rooms->settleClock($room)->state())
            ->header('Cache-Control', 'no-store');
    }
}
