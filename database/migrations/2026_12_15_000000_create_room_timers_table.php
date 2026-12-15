<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_timers', function (Blueprint $table) {
            $table->id();
            // rooms.code is not a unique key, so there is no foreign key; Room's events keep this in step.
            $table->string('room_code')->unique();
            // Milliseconds left on each clock at the moment `turn_started_ms`.
            $table->unsignedBigInteger('red_ms');
            $table->unsignedBigInteger('black_ms');
            $table->unsignedInteger('increment_ms')->default(0);
            $table->string('turn', 5)->nullable();                    // whose clock is running
            $table->unsignedBigInteger('turn_started_ms')->nullable(); // Unix time in ms (no time zones)
            $table->boolean('over')->default(false);
            $table->string('result', 5)->nullable();                  // winner on time: red | black
            $table->unsignedInteger('rev')->default(1);               // bumped on every change
            $table->timestamps();

            $table->index(['over', 'turn']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_timers');
    }
};
