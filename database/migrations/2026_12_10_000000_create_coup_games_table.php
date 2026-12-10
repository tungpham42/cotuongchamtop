<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Secret state of online Cờ úp rooms.
 *
 * Deliberately NOT a column on `rooms`: that table is serialised all over the place
 * (RoomUpdated broadcasts, getLatestRoom/getNewRoom return the whole row, lobby tables),
 * and the deal (which face-down piece is what) must never reach any browser.
 * A room is a Cờ úp room if and only if a row exists here for its code.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('coup_games', function (Blueprint $table) {
            $table->id();
            $table->string('room_code')->unique();
            $table->longText('state');                       // full engine state, JSON, incl. hidden identities
            $table->unsignedInteger('version')->default(1);  // +1 per accepted move, used for cheap polling
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coup_games');
    }
};
