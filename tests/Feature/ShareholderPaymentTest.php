<?php

namespace Tests\Feature;

use App\Mail\ShareholderPaymentMail;
use App\Models\PayosPayment;
use App\Models\Shareholder;
use App\Models\ShareholderPayment;
use App\Models\ShareholderPaymentIncome;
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

        // Covering both: each order already has 60% taken, so 40% is free, not -20%.
        $this->getJson(route('admin.shareholder-payments.quote', [
            'shareholder_id' => $this->shareholder('Q')->id, 'percentage' => 40,
        ] + $range(14, 1)))
            ->assertOk()->assertJson(['revenue' => 2000001, 'amount' => 800000, 'available' => 40, 'count' => 2, 'error' => null])
            ->assertJsonMissingPath('incomes');
        $pay('C', 40.01, $range(14, 1))->assertSessionHasErrors('percentage');
        $pay('D', 40, $range(14, 1))->assertSessionHasNoErrors();
        $pay('E', 0.01, $range(8, 8))->assertSessionHasErrors('percentage');

        $pay('F', 10, $range(7, 0))->assertSessionHasErrors('period_to');
        $pay('G', 10, $range(30, 20))->assertSessionHasErrors('percentage'); // no revenue
        $pay('H', 100.5, $range(30, 20))->assertSessionHasErrors('percentage');
        $this->assertSame(3, ShareholderPayment::count());
    }

    public function test_each_payout_is_linked_to_the_paid_payos_orders_it_takes_from(): void
    {
        $this->actingAs($this->admin());
        $this->revenue(100000, now()->subDays(5));
        $this->revenue(33333, now()->subDays(4));
        [$first, $second] = PayosPayment::orderBy('id')->get()->all();
        $a = $this->shareholder('A');
        $terms = [
            'shareholder_id' => $a->id, 'percentage' => 10,
            'period_from' => now()->subDays(7)->toDateString(), 'period_to' => now()->subDay()->toDateString(),
        ];

        $this->post(route('admin.shareholder-payments.store'), $terms)->assertSessionHasNoErrors();
        $payout = ShareholderPayment::firstOrFail();
        $this->assertSame([10000, 3333], $payout->incomes()->orderBy('id')->pluck('share_amount')->all());
        $this->assertSame(13333, $payout->amount);
        $this->assertSame(133333, $payout->revenue_base);

        // Cancelling frees the orders.
        $this->delete(route('admin.shareholder-payments.destroy', $payout));
        $this->assertSame(0, ShareholderPaymentIncome::count());

        $this->post(route('admin.shareholder-payments.store'), $terms)->assertSessionHasNoErrors();
        $payout = ShareholderPayment::firstOrFail();
        $this->post(route('admin.shareholder-payments.confirm', $payout), ['transferred' => 1]);

        // The same period again: nothing left for this shareholder.
        $this->post(route('admin.shareholder-payments.store'), $terms)->assertSessionHasErrors('percentage');

        // An order that shows up late in the period is paid on its own.
        $this->revenue(50000, now()->subDays(3));
        $this->post(route('admin.shareholder-payments.store'), $terms)->assertSessionHasNoErrors();
        $late = ShareholderPayment::latest('id')->firstOrFail();
        $this->assertSame(5000, $late->amount);
        $this->assertSame(1, $late->incomes()->count());

        $this->get(route('admin.shareholder-payments.show', $late))->assertOk()
            ->assertSee('#' . $late->incomes()->first()->order_code);
        $this->get(route('admin.finance.show', $first))->assertOk()->assertSee($payout->transferNote());
        $this->get(route('admin.finance.transactions'))->assertOk()->assertSee('10.000 ₫');
        $this->assertStringContainsString(",10000\n", $this->get(route('admin.finance.transactions.export'))->streamedContent());

        // Payout history outlives a deleted order.
        $second->delete();
        $this->assertSame(13333, (int) $payout->incomes()->sum('share_amount'));
        $this->get(route('admin.shareholder-payments.show', $payout))->assertOk()->assertSee('đơn đã bị xóa');
    }

    public function test_migration_links_existing_payouts_to_their_orders(): void
    {
        $migration = require database_path('migrations/2026_12_30_000003_create_shareholder_payment_incomes_table.php');
        $migration->down();

        $this->revenue(100005, now()->subDays(3));
        $this->revenue(100005, now()->subDays(2));
        $payout = $this->shareholder('Old')->payments()->create([
            'amount' => 20001, 'percentage' => 10, 'revenue_base' => 200010,
            'period_from' => now()->subDays(7), 'period_to' => now()->subDay(),
            'bank_name' => 'Vietcombank', 'bank_bin' => '970436', 'bank_account' => '123456',
        ]);
        // Recorded after the payout was made, so it was not part of it.
        $this->travel(1)->minutes();
        $this->revenue(70000, now()->subDays(2));

        $migration->up();

        $this->assertSame([10000, 10001], $payout->incomes()->orderBy('id')->pluck('share_amount')->all());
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
