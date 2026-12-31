<?php

namespace Tests\Feature;

use App\Models\PanelComment;
use App\Models\PanelCommentReaction;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminCommentTest extends TestCase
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
            $table->boolean('is_admin')->default(false);
            $table->string('profile_picture')->default('avatar.png');
            $table->timestamp('last_seen_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        (require database_path('migrations/2027_01_01_000001_create_panel_comments_table.php'))->up();
        (require database_path('migrations/2027_01_01_000002_add_locale_to_panel_comments_table.php'))->up();
    }

    private function user(string $name, bool $admin = false): User
    {
        return User::forceCreate(['name' => $name, 'email' => "{$name}@example.com", 'is_admin' => $admin, 'profile_picture' => 'avatar.png']);
    }

    private function comment(User $user, array $attributes = []): PanelComment
    {
        return PanelComment::create($attributes + [
            'location' => 'ai.hardest', 'location_id' => '', 'user_id' => $user->id, 'depth' => 1, 'body' => 'Hay quá',
        ]);
    }

    public function test_only_admins_get_in(): void
    {
        $this->get('/admin/comments')->assertRedirect();
        $this->actingAs($this->user('an'))->get('/admin/comments')->assertForbidden();
        $this->actingAs($this->user('binh'))->delete('/admin/comments/' . $this->comment($this->user('chi'))->id)->assertForbidden();
        $this->assertDatabaseCount('panel_comments', 1);
    }

    public function test_list_search_and_filters(): void
    {
        $admin = $this->user('admin', true);
        $root = $this->comment($admin, ['body' => 'Khai cuộc pháo đầu']);
        $this->comment($admin, ['body' => 'Đồng ý nhé', 'parent_id' => $root->id, 'depth' => 2]);
        $this->comment($admin, ['body' => 'Thế cờ khó', 'location' => 'puzzle.rating', 'location_id' => 'the-co-1']);

        $this->actingAs($admin)->get('/admin/comments')->assertOk()->assertSee('Khai cuộc pháo đầu')->assertSee('Thế cờ khó');
        $this->get('/admin/comments?q=khó')->assertSee('Thế cờ khó')->assertDontSee('Khai cuộc pháo đầu');
        $this->get('/admin/comments?type=reply')->assertSee('Đồng ý nhé')->assertDontSee('Thế cờ khó');
        $this->get('/admin/comments?location=puzzle.rating&location_id=the-co-1')->assertSee('Thế cờ khó')->assertDontSee('Đồng ý nhé');
    }

    public function test_filter_by_language(): void
    {
        $admin = $this->user('admin', true);
        $this->comment($admin, ['body' => 'Khai cuộc hay']);
        $this->comment($admin, ['body' => 'Nice opening', 'locale' => 'en']);

        $this->actingAs($admin)->get('/admin/comments?locale=en')
            ->assertOk()->assertSee('Nice opening')->assertDontSee('Khai cuộc hay');
    }

    public function test_create_reply_read_and_update(): void
    {
        $admin = $this->user('admin', true);
        $this->actingAs($admin);

        $this->get('/admin/comments/create')->assertOk();
        $this->post('/admin/comments', ['locale' => 'en', 'location' => 'puzzle.rating', 'body' => 'x'])->assertSessionHasErrors('location_id');
        $this->post('/admin/comments', ['locale' => 'en', 'location' => 'puzzle.rating', 'location_id' => 'the-co-1', 'body' => 'Chào'])->assertRedirect();
        $root = PanelComment::firstOrFail();

        $this->get("/admin/comments/create?parent_id={$root->id}")->assertOk()->assertSee('Chào');
        $this->post('/admin/comments', ['parent_id' => $root->id, 'body' => 'Trả lời'])->assertRedirect();
        $this->assertDatabaseHas('panel_comments', ['parent_id' => $root->id, 'depth' => 2, 'locale' => 'en', 'location_id' => 'the-co-1']);

        $this->get("/admin/comments/{$root->id}")->assertOk()->assertSee('Trả lời')->assertSee('Xem trên trang');
        $this->get("/admin/comments/{$root->id}/edit")->assertOk();
        $this->put("/admin/comments/{$root->id}", ['body' => 'Đã sửa', 'location' => 'ai.home'])->assertRedirect();
        $this->assertDatabaseHas('panel_comments', ['id' => $root->id, 'body' => 'Đã sửa', 'location' => 'puzzle.rating']);
        $this->put("/admin/comments/{$root->id}", ['body' => ''])->assertSessionHasErrors('body');

        $deepest = $this->comment($admin, ['depth' => PanelComment::MAX_DEPTH]);
        $this->post('/admin/comments', ['parent_id' => $deepest->id, 'body' => 'x'])->assertSessionHasErrors('body');
    }

    public function test_every_location_has_a_working_detail_page(): void
    {
        $this->actingAs($this->user('admin', true));

        foreach (array_keys(config('comments_panel.locations')) as $location) {
            $comment = $this->comment(auth()->user(), ['location' => $location, 'location_id' => 'abc']);
            $this->get("/admin/comments/{$comment->id}")->assertOk();
        }
    }

    public function test_delete_removes_replies_and_reactions(): void
    {
        $admin = $this->user('admin', true);
        $root = $this->comment($admin);
        $reply = $this->comment($admin, ['parent_id' => $root->id, 'depth' => 2]);
        PanelCommentReaction::create(['panel_comment_id' => $reply->id, 'user_id' => $admin->id, 'value' => 1]);
        $other = $this->comment($admin);
        $third = $this->comment($admin);

        $this->actingAs($admin)->delete("/admin/comments/{$root->id}", ['to_index' => 1])->assertRedirect('/admin/comments');
        $this->assertDatabaseCount('panel_comments', 2);
        $this->assertDatabaseCount('panel_comment_reactions', 0);

        $this->delete('/admin/comments', ['ids' => [$other->id, $third->id]])->assertRedirect();
        $this->assertDatabaseCount('panel_comments', 0);
        $this->delete('/admin/comments', [])->assertSessionHasErrors('ids');
    }
}
