<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CommentsPanelTest extends TestCase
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
            $table->string('profile_picture')->default('avatar.png');
            $table->timestamp('last_seen_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        (require database_path('migrations/2027_01_01_000001_create_panel_comments_table.php'))->up();
        (require database_path('migrations/2027_01_01_000002_add_locale_to_panel_comments_table.php'))->up();
    }

    private function player(string $name): User
    {
        // A stored picture keeps the tests independent of GD (generated avatars).
        return User::forceCreate(['name' => $name, 'email' => "{$name}@example.com", 'profile_picture' => 'avatar.png']);
    }

    private function comment(User $user, ?int $parentId = null, array $page = ['location' => 'ai.hardest'], string $locale = 'vi')
    {
        return $this->actingAs($user)->postJson('/comments-panel', $page + ['locale' => $locale, 'body' => 'Hay quá', 'parent_id' => $parentId]);
    }

    public function test_guests_can_read_but_not_write(): void
    {
        $id = $this->comment($this->player('an'))->json('comment.id');
        $this->app['auth']->logout();

        $this->getJson('/comments-panel?locale=vi&location=ai.hardest')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('comments.0.my_reaction', 0);
        $this->postJson('/comments-panel', ['locale' => 'vi', 'location' => 'ai.hardest', 'body' => 'x'])->assertUnauthorized();
        $this->postJson("/comments-panel/{$id}/reaction", ['value' => 1])->assertUnauthorized();

        $html = view('layouts.partials.commentsPanel', ['location' => 'ai.hardest'])->render();
        $this->assertStringContainsString('data-auth="0"', $html);
        $this->assertStringContainsString('comments-panel/login', $html);
        $this->assertStringNotContainsString('<textarea', $html);
    }

    public function test_login_link_only_remembers_pages_on_this_site(): void
    {
        $this->get('/comments-panel/login?to=/the-co')->assertSessionHas('previousUrl', url('/the-co') . '#xq-comments');

        session()->forget('previousUrl');
        $this->get('/comments-panel/login?to=//evil.example')->assertSessionMissing('previousUrl');
        $this->get('/comments-panel/login?to=https://evil.example')->assertSessionMissing('previousUrl');
    }

    public function test_replies_stop_at_three_levels(): void
    {
        $user = $this->player('an');

        $first = $this->comment($user)->assertCreated()->json('comment.id');
        $second = $this->comment($user, $first)->assertCreated()->json('comment.id');
        $third = $this->comment($user, $second)->assertCreated()->assertJsonPath('comment.depth', 3)->json('comment.id');
        $this->comment($user, $third)->assertStatus(422);

        $this->actingAs($user)->getJson('/comments-panel?locale=vi&location=ai.hardest')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('comments.0.replies.0.replies.0.id', $third);
    }

    public function test_each_location_has_its_own_thread(): void
    {
        $user = $this->player('an');
        $puzzle = ['location' => 'puzzle.rating', 'location_id' => 'the-co-1'];
        $id = $this->comment($user, null, $puzzle)->assertCreated()->json('comment.id');

        $this->assertDatabaseHas('panel_comments', $puzzle);
        $this->actingAs($user)->getJson('/comments-panel?locale=vi&location=ai.home')->assertJsonPath('total', 0);
        $this->actingAs($user)->getJson('/comments-panel?locale=vi&location=puzzle.rating&location_id=the-co-2')->assertJsonPath('total', 0);

        // A reply cannot cross pages, unknown pages and missing item ids are refused.
        $this->comment($user, $id)->assertStatus(422);
        $this->comment($user, null, ['location' => 'nope'])->assertStatus(422);
        $this->comment($user, null, ['location' => 'puzzle.rating'])->assertStatus(422);
    }

    public function test_each_language_has_its_own_thread(): void
    {
        $user = $this->player('an');
        $page = ['location' => 'ai.hardest'];
        $vi = $this->comment($user)->assertCreated()->json('comment.id');
        $en = $this->comment($user, null, $page, 'en')->assertCreated()->json('comment.id');

        foreach (['vi' => $vi, 'en' => $en] as $locale => $id) {
            $this->getJson("/comments-panel?locale={$locale}&location=ai.hardest")
                ->assertJsonPath('total', 1)
                ->assertJsonPath('comments.0.id', $id);
        }
        $this->getJson('/comments-panel?locale=ja&location=ai.hardest')->assertJsonPath('total', 0);

        // A reply cannot cross languages; a missing or unknown language is refused.
        $this->comment($user, $vi, $page, 'en')->assertStatus(422);
        $this->comment($user, null, $page, 'xx')->assertStatus(422);
        $this->getJson('/comments-panel?location=ai.hardest')->assertStatus(422);

        app()->setLocale('en');
        $html = view('layouts.partials.commentsPanel', $page)->render();
        $this->assertStringContainsString('data-locale="en"', $html);
    }

    public function test_like_and_dislike_toggle_and_replace_each_other(): void
    {
        $an = $this->player('an');
        $binh = $this->player('binh');
        $id = $this->comment($an)->json('comment.id');
        $url = "/comments-panel/{$id}/reaction";

        $this->actingAs($an)->postJson($url, ['value' => 1])->assertJson(['likes' => 1, 'dislikes' => 0, 'my_reaction' => 1]);
        $this->actingAs($binh)->postJson($url, ['value' => 1])->assertJson(['likes' => 2]);
        $this->actingAs($an)->postJson($url, ['value' => -1])->assertJson(['likes' => 1, 'dislikes' => 1, 'my_reaction' => -1]);
        $this->actingAs($an)->postJson($url, ['value' => -1])->assertJson(['dislikes' => 0, 'my_reaction' => 0]);
        $this->actingAs($an)->postJson($url, ['value' => 5])->assertStatus(422);
    }

    public function test_panel_renders_for_a_logged_in_player(): void
    {
        $this->actingAs($this->player('an'));
        $html = view('layouts.partials.commentsPanel', ['location' => 'puzzle.rating', 'locationId' => 'the-co-1'])->render();

        $this->assertStringContainsString('data-location="puzzle.rating"', $html);
        $this->assertStringContainsString('data-location-id="the-co-1"', $html);
    }
}
