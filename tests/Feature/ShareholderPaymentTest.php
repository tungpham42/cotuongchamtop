<?php

namespace Tests\Feature;

use App\Mail\ShareholderPaymentMail;
use App\Models\PayosPayment;
use App\Models\Shareholder;
use App\Models\ShareholderPayment;
use App\Models\User;
use App\Services\VietQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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

        // 10% of last week's 5.000.000 ₫ = 500.000 ₫.
        $this->revenue(5000000, now()->subDays(3));
        $payout = [
            'shareholder_id' => $shareholder->id, 'percentage' => 10,
            'period_from' => now()->subDays(7)->toDateString(), 'period_to' => now()->subDay()->toDateString(),
        ];
        $this->post(route('admin.shareholder-payments.store'), $payout)->assertSessionHasNoErrors();
        $this->post(route('admin.shareholder-payments.store'), ['percentage' => 20] + $payout)->assertSessionHas('error');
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

    private function revenue(int $amount, $paidAt): void
    {
        static $code = 5000;

        PayosPayment::create([
            'user_id' => User::factory()->create()->id, 'order_code' => ++$code,
            'amount' => $amount, 'status' => PayosPayment::STATUS_PAID, 'paid_at' => $paidAt,
        ]);
    }

    private function shareholder(string $name): Shareholder
    {
        return Shareholder::create([
            'name' => $name, 'bank_name' => 'Vietcombank', 'bank_bin' => '970436',
            'bank_account' => '123456', 'email' => 'a@example.com',
        ]);
    }

    public function test_percentages_of_overlapping_periods_cannot_exceed_100(): void
    {
        $this->actingAs($this->admin());
        $this->revenue(1000001, now()->subDays(10));
        $this->revenue(1000000, now()->subDays(3));
        $range = fn (int $from, int $to) => [
            'period_from' => now()->subDays($from)->toDateString(),
            'period_to' => now()->subDays($to)->toDateString(),
        ];
        $pay = fn (string $name, float $percentage, array $period) => $this->post(
            route('admin.shareholder-payments.store'),
            ['shareholder_id' => $this->shareholder($name)->id, 'percentage' => $percentage] + $period
        );

        // Two periods that don't touch each other may each give 60%.
        $pay('A', 60, $range(14, 8))->assertSessionHasNoErrors();
        $pay('B', 60, $range(7, 1))->assertSessionHasNoErrors();
        // Rounded down to whole đồng.
        $this->assertSame(600000, ShareholderPayment::first()->amount);
        $this->assertSame(1000001, ShareholderPayment::first()->revenue_base);

        // Covering both: each day already has 60% taken, so 40% is free, not -20%.
        $this->getJson(route('admin.shareholder-payments.quote', ['percentage' => 40] + $range(14, 1)))
            ->assertOk()->assertJson(['revenue' => 2000001, 'amount' => 800000, 'available' => 40, 'error' => null]);
        $pay('C', 40.01, $range(14, 1))->assertSessionHasErrors('percentage');
        $pay('D', 40, $range(14, 1))->assertSessionHasNoErrors();
        $pay('E', 0.01, $range(8, 8))->assertSessionHasErrors('percentage');

        $pay('F', 10, $range(7, 0))->assertSessionHasErrors('period_to');
        $pay('G', 10, $range(30, 20))->assertSessionHasErrors('percentage'); // no revenue
        $pay('H', 100.5, $range(30, 20))->assertSessionHasErrors('percentage');
        $this->assertSame(3, ShareholderPayment::count());
    }

    public function test_finance_panel_counts_confirmed_payouts_as_money_out(): void
    {
        $this->actingAs($this->admin());
        $this->revenue(2000000, now()->subDays(3));
        $payment = $this->shareholder('Tran Thi B')->payments()->create([
            'amount' => 250000, 'percentage' => 12.5, 'revenue_base' => 2000000,
            'period_from' => now()->subDays(7), 'period_to' => now()->subDay(),
            'bank_name' => 'Vietcombank', 'bank_bin' => '970436', 'bank_account' => '123456',
            'status' => ShareholderPayment::PENDING,
        ]);

        $this->get(route('admin.finance.index'))->assertOk()->assertDontSee('Tran Thi B')->assertSee('250.000 ₫');

        $payment->update(['status' => ShareholderPayment::PAID, 'paid_at' => now()]);

        $this->get(route('admin.finance.index'))->assertOk()
            ->assertSee('Tran Thi B')->assertSee('12,5%')->assertSee('100,0%')->assertSee('12,5% tiền vào');
        $this->get(route('admin.shareholder-payments.show', $payment))->assertOk()->assertSee('12,5% của 2.000.000 ₫');
        $this->assertStringContainsString('12,5%', (new ShareholderPaymentMail($payment->refresh()))->render());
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
