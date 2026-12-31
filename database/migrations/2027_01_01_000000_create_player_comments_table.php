<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('player_comments', function (Blueprint $table) {
            $table->id();
            // Which discussion the comment belongs to: "room:{code}", "puzzle:{slug}", "general"...
            $table->string('thread_key', 191);
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('player_comments')->cascadeOnDelete();
            // 1 = comment, 2 = reply, 3 = reply to a reply.
            $table->unsignedTinyInteger('depth')->default(1);
            $table->text('body');
            $table->timestamps();

            $table->index(['thread_key', 'parent_id', 'id']);
        });

        Schema::create('player_comment_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_comment_id')->constrained('player_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->tinyInteger('value'); // 1 = like, -1 = dislike
            $table->timestamps();

            $table->unique(['player_comment_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_comment_reactions');
        Schema::dropIfExists('player_comments');
    }
};
