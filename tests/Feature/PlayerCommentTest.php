<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PlayerCommentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Always an in-memory database, so the real one is never touched.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('profile_picture')->default('avatar.png');
            $table->timestamp('last_seen_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        (require database_path('migrations/2027_01_01_000000_create_player_comments_table.php'))->up();
    }

    private function player(string $name): User
    {
        return User::forceCreate(['name' => $name, 'email' => "{$name}@example.com"]);
    }

    private function post_comment(User $user, ?int $parentId = null, string $thread = 'room:abc')
    {
        return $this->actingAs($user)->postJson('/player-comments', [
            'thread' => $thread,
            'body' => 'Hay quá',
            'parent_id' => $parentId,
        ]);
    }

    public function test_guests_are_rejected(): void
    {
        $this->getJson('/player-comments?thread=room:abc')->assertUnauthorized();
        $this->postJson('/player-comments', ['thread' => 'room:abc', 'body' => 'x'])->assertUnauthorized();
    }

    public function test_replies_stop_at_three_levels(): void
    {
        $user = $this->player('an');

        $first = $this->post_comment($user)->assertCreated()->json('comment.id');
        $second = $this->post_comment($user, $first)->assertCreated()->json('comment.id');
        $third = $this->post_comment($user, $second)->assertCreated()->assertJsonPath('comment.depth', 3)->json('comment.id');
        $this->post_comment($user, $third)->assertStatus(422);

        $this->actingAs($user)->getJson('/player-comments?thread=room:abc')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('comments.0.replies.0.replies.0.id', $third);
    }

    public function test_a_reply_cannot_cross_threads(): void
    {
        $user = $this->player('an');
        $id = $this->post_comment($user)->json('comment.id');

        $this->post_comment($user, $id, 'room:other')->assertStatus(422);
    }

    public function test_like_and_dislike_toggle_and_replace_each_other(): void
    {
        $an = $this->player('an');
        $binh = $this->player('binh');
        $id = $this->post_comment($an)->json('comment.id');
        $url = "/player-comments/{$id}/reaction";

        $this->actingAs($an)->postJson($url, ['value' => 1])->assertJson(['likes' => 1, 'dislikes' => 0, 'my_reaction' => 1]);
        $this->actingAs($binh)->postJson($url, ['value' => 1])->assertJson(['likes' => 2]);
        $this->actingAs($an)->postJson($url, ['value' => -1])->assertJson(['likes' => 1, 'dislikes' => 1, 'my_reaction' => -1]);
        $this->actingAs($an)->postJson($url, ['value' => -1])->assertJson(['dislikes' => 0, 'my_reaction' => 0]);
        $this->actingAs($an)->postJson($url, ['value' => 5])->assertStatus(422);

        $this->actingAs($binh)->getJson('/player-comments?thread=room:abc')
            ->assertJsonPath('comments.0.likes', 1)
            ->assertJsonPath('comments.0.my_reaction', 1);
    }

    public function test_panel_renders_only_for_logged_in_players(): void
    {
        $view = 'layouts.partials.commentsPanel';

        $this->assertSame('', trim(view($view)->render()));

        $this->actingAs($this->player('an'));
        $html = view($view, ['roomCode' => 'abc'])->render();
        $this->assertStringContainsString('data-thread="room:abc"', $html);
    }
}
