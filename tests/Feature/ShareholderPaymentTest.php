<?php

namespace Tests\Feature;

use App\Mail\ShareholderPaymentMail;
use App\Models\Shareholder;
use App\Models\ShareholderPayment;
use App\Models\User;
use App\Services\VietQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravolt\Avatar\Facade as Avatar;
use Tests\TestCase;

class ShareholderPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // The admin header draws an avatar, which needs ext-gd; not under test here.
        Avatar::shouldReceive('create->setDimension->setFontSize->toBase64')->andReturn('data:,');
    }

    private function admin(bool $isAdmin = true): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => $isAdmin])->save();

        return $user;
    }

    public function test_admin_pays_a_shareholder_and_both_are_emailed_once(): void
    {
        Mail::fake();
        config(['shareholders.admin_email' => 'boss@example.com']);
        $this->actingAs($this->admin());

        $this->post(route('admin.shareholders.store'), [
            'name' => 'Nguyen Van A', 'bank_bin' => '970436', 'bank_account' => '0123 456 789',
            'email' => 'a@example.com',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $shareholder = Shareholder::firstOrFail();
        $this->assertSame('Vietcombank', $shareholder->bank_name);

        $payout = ['shareholder_id' => $shareholder->id, 'amount' => 500000];
        $this->post(route('admin.shareholder-payments.store'), $payout)->assertSessionHasNoErrors();
        $this->post(route('admin.shareholder-payments.store'), ['amount' => 900000] + $payout)->assertSessionHas('error');
        $this->assertSame(1, ShareholderPayment::count());
        $payment = ShareholderPayment::firstOrFail();

        foreach ([
            route('admin.shareholders.index'), route('admin.shareholders.create'),
            route('admin.shareholders.show', $shareholder), route('admin.shareholders.edit', $shareholder),
            route('admin.shareholder-payments.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('admin.shareholder-payments.show', $payment))->assertOk()->assertSee('<svg', false);

        $this->post(route('admin.shareholder-payments.confirm', $payment))->assertSessionHasErrors('transferred');
        Mail::assertNothingSent();

        $this->post(route('admin.shareholder-payments.confirm', $payment), ['transferred' => 1]);
        $this->post(route('admin.shareholder-payments.confirm', $payment), ['transferred' => 1]);

        Mail::assertSent(ShareholderPaymentMail::class, 2);
        Mail::assertSent(ShareholderPaymentMail::class, fn ($m) => $m->hasTo('a@example.com') && ! $m->forAdmin);
        Mail::assertSent(ShareholderPaymentMail::class, fn ($m) => $m->hasTo('boss@example.com') && $m->forAdmin);
        $this->assertTrue($payment->refresh()->isPaid());
        $this->assertSame(500000, $payment->amount);
        $this->assertNotNull($payment->paid_at);
        $this->assertStringContainsString('6789', (new ShareholderPaymentMail($payment))->render());
        $this->get(route('admin.shareholder-payments.show', $payment))->assertOk();

        $this->delete(route('admin.shareholders.destroy', $shareholder));
        $this->get(route('admin.shareholder-payments.index'))->assertOk()->assertSee('Nguyen Van A');
    }

    public function test_migration_moves_old_values_into_a_payout(): void
    {
        $migration = require database_path('migrations/2026_12_30_000001_move_amount_and_paid_at_to_shareholder_payments.php');
        $migration->down();
        DB::table('shareholders')->insert([
            'name' => 'B', 'bank_name' => 'ACB', 'bank_bin' => '970416', 'bank_account' => '1234',
            'email' => 'b@example.com', 'amount' => 70000, 'paid_at' => '2026-12-01 10:00:00',
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('shareholders', 'amount'));
        $this->assertDatabaseHas('shareholder_payments', ['amount' => 70000, 'status' => 'paid']);
    }

    public function test_non_admins_are_blocked(): void
    {
        $this->actingAs($this->admin(false))->get(route('admin.shareholders.index'))->assertForbidden();
    }

    public function test_vietqr_payload(): void
    {
        $service = new VietQrService();
        $this->assertSame('29B1', $service->crc16('123456789'));

        $payload = $service->payload('970436', '0123456789', 500000, 'SHP1');
        $this->assertStringStartsWith('000201010212', $payload);
        $this->assertStringContainsString('0006970436' . '01100123456789', $payload);
        $this->assertStringContainsString('5406500000', $payload);
        $this->assertSame($service->crc16(substr($payload, 0, -4)), substr($payload, -4));
    }
}
