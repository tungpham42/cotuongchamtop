<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('panel_comments', function (Blueprint $table) {
            $table->id();
            // Page the comment belongs to and is shown on: "ai.home", "ai.hardest", "puzzle.rating"...
            $table->string('location', 50);
            // Item on that page (puzzle slug...). Empty string for one-thread pages.
            $table->string('location_id', 191)->default('');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('panel_comments')->cascadeOnDelete();
            // 1 = comment, 2 = reply, 3 = reply to a reply.
            $table->unsignedTinyInteger('depth')->default(1);
            $table->text('body');
            $table->timestamps();

            $table->index(['location', 'location_id', 'parent_id', 'id'], 'panel_comments_location_index');
        });

        Schema::create('panel_comment_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('panel_comment_id')->constrained('panel_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->tinyInteger('value'); // 1 = like, -1 = dislike
            $table->timestamps();

            $table->unique(['panel_comment_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panel_comment_reactions');
        Schema::dropIfExists('panel_comments');
    }
};
