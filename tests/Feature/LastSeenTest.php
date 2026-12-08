<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LastSeenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_test/web', fn () => 'ok');
        Route::middleware('api')->post('/api/_test/api', fn () => response()->json(['auth' => auth()->check()]));
    }

    private function staleUser(): User
    {
        $user = User::factory()->create();
        User::whereKey($user->id)->toBase()->update([
            'last_seen_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        return $user->fresh();
    }

    private function assertSeenNow(User $user): void
    {
        $this->assertTrue($user->fresh()->is_online);
    }

    /** A real session cookie, as the browser would send it to /api. */
    private function sessionCookieFor(User $user): string
    {
        $session = app('session')->driver();
        $session->start();
        $session->put(Auth::guard('web')->getName(), $user->id);
        $session->save();
        $id = $session->getId();
        // Drop the in-memory copy so only the cookie can identify the user.
        $session->flush();
        // Saving a database session resolves the guard; forget that too.
        Auth::forgetGuards();

        $name = config('session.cookie');

        return Crypt::encryptString(
            CookieValuePrefix::create($name, Crypt::getKey()) . $id
        );
    }

    public function test_login_updates_last_seen()
    {
        $user = $this->staleUser();

        Auth::login($user);

        $this->assertSeenNow($user);
    }

    public function test_web_request_updates_last_seen_without_touching_updated_at()
    {
        $user = $this->staleUser();

        // actingAs() does not fire the Login event, so only the middleware runs.
        $this->actingAs($user)->get('/_test/web')->assertOk();

        $this->assertSeenNow($user);
        $this->assertEquals($user->updated_at, $user->fresh()->updated_at);
    }

    public function test_api_request_with_session_cookie_updates_last_seen_without_logging_in()
    {
        $user = $this->staleUser();

        $this->withUnencryptedCookie(config('session.cookie'), $this->sessionCookieFor($user))
            ->withCredentials()
            ->postJson('/api/_test/api')
            ->assertOk()
            ->assertJson(['auth' => false]);

        $this->assertSeenNow($user);
    }

    public function test_guest_or_forged_requests_update_nobody()
    {
        $user = $this->staleUser();

        $this->postJson('/api/_test/api', ['id' => $user->id])->assertOk();
        $this->withUnencryptedCookie(config('session.cookie'), 'forged')
            ->withCredentials()
            ->postJson('/api/_test/api')
            ->assertOk();

        $this->assertEquals($user->last_seen_at, $user->fresh()->last_seen_at);
    }

    public function test_user_never_seen_is_offline()
    {
        $this->assertFalse(User::factory()->create()->fresh()->is_online);
    }
}
