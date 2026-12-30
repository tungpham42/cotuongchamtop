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

        // 10% of one 5.000.000 ₫ order = 500.000 ₫.
        $this->revenue(5000000, now()->subDays(3));
        $payout = [
            'shareholder_id' => $shareholder->id, 'percentage' => 10,
            'order_code' => PayosPayment::firstOrFail()->order_code,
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

    private function revenue(int $amount, $paidAt, string $status = PayosPayment::STATUS_PAID): PayosPayment
    {
        static $code = 5000;

        return PayosPayment::create([
            'user_id' => User::factory()->create()->id, 'order_code' => ++$code,
            'amount' => $amount, 'status' => $status, 'paid_at' => $paidAt,
        ]);
    }

    private function shareholder(string $name): Shareholder
    {
        return Shareholder::create([
            'name' => $name, 'bank_name' => 'Vietcombank', 'bank_bin' => '970436',
            'bank_account' => '123456', 'email' => 'a@example.com',
        ]);
    }

    public function test_percentages_of_one_order_cannot_exceed_100(): void
    {
        $this->actingAs($this->admin());
        $order = $this->revenue(1000001, now()->subDays(3));
        $other = $this->revenue(1000000, now()->subDays(2));
        $unpaid = $this->revenue(1000000, null, PayosPayment::STATUS_PENDING);
        $pay = fn (string $name, float $percentage, PayosPayment $from) => $this->post(
            route('admin.shareholder-payments.store'),
            ['shareholder_id' => $this->shareholder($name)->id, 'percentage' => $percentage, 'order_code' => $from->order_code]
        );

        $pay('A', 60, $order)->assertSessionHasNoErrors();
        // Rounded down to whole đồng.
        $this->assertSame(600000, ShareholderPayment::first()->amount);
        $this->assertSame(1000001, ShareholderPayment::first()->revenue_base);

        $this->getJson(route('admin.shareholder-payments.quote', [
            'shareholder_id' => $this->shareholder('Q')->id, 'percentage' => 40, 'order_code' => $order->order_code,
        ]))
            ->assertOk()->assertJson(['revenue' => 1000001, 'amount' => 400000, 'available' => 40, 'error' => null])
            ->assertJsonMissingPath('income');
        $pay('C', 40.01, $order)->assertSessionHasErrors('percentage');
        $pay('D', 40, $order)->assertSessionHasNoErrors();
        $pay('E', 0.01, $order)->assertSessionHasErrors('percentage');
        // The limit is per order.
        $pay('F', 100, $other)->assertSessionHasNoErrors();

        $pay('G', 10, $unpaid)->assertSessionHasErrors('order_code');
        $pay('H', 100.5, $other)->assertSessionHasErrors('percentage');
        $this->assertSame(3, ShareholderPayment::count());
    }

    public function test_each_payout_maps_to_exactly_one_payos_order(): void
    {
        $this->actingAs($this->admin());
        $first = $this->revenue(100000, now()->subDays(5));
        $second = $this->revenue(33333, now()->subDays(4));
        $a = $this->shareholder('A');
        $terms = ['shareholder_id' => $a->id, 'percentage' => 10, 'order_code' => $first->order_code];

        $this->post(route('admin.shareholder-payments.store'), $terms)->assertSessionHasNoErrors();
        $payout = ShareholderPayment::firstOrFail();
        $this->assertSame(1, $payout->incomes()->count());
        $this->assertSame($first->id, $payout->income->payos_payment_id);
        $this->assertSame(10000, $payout->income->share_amount);
        $this->assertSame(10000, $payout->amount);
        $this->assertSame(100000, $payout->revenue_base);

        // While one is pending, asking for another order is refused.
        $this->post(route('admin.shareholder-payments.store'), ['order_code' => $second->order_code] + $terms)
            ->assertSessionHas('error');
        $this->assertSame(1, ShareholderPayment::count());

        // Cancelling frees the order.
        $this->delete(route('admin.shareholder-payments.destroy', $payout));
        $this->assertSame(0, ShareholderPaymentIncome::count());

        $this->post(route('admin.shareholder-payments.store'), $terms)->assertSessionHasNoErrors();
        $payout = ShareholderPayment::firstOrFail();
        $this->post(route('admin.shareholder-payments.confirm', $payout), ['transferred' => 1]);

        // A shareholder takes from an order only once.
        $this->post(route('admin.shareholder-payments.store'), ['percentage' => 5] + $terms)
            ->assertSessionHasErrors('percentage');

        $this->post(route('admin.shareholder-payments.store'), ['order_code' => $second->order_code] + $terms)
            ->assertSessionHasNoErrors();
        $next = ShareholderPayment::latest('id')->firstOrFail();
        $this->assertSame(3333, $next->amount);

        $this->get(route('admin.shareholder-payments.index', ['order' => $second->order_code]))->assertOk()
            ->assertSee('value="' . $second->order_code . '"', false);
        $this->get(route('admin.shareholder-payments.show', $next))->assertOk()->assertSee('#' . $second->order_code);
        $this->assertStringContainsString('#' . $first->order_code, (new ShareholderPaymentMail($payout->refresh()))->render());
        $this->get(route('admin.finance.index'))->assertOk()->assertSee('#' . $first->order_code);
        $this->get(route('admin.finance.show', $first))->assertOk()->assertSee($payout->transferNote());
        $this->get(route('admin.finance.transactions'))->assertOk()->assertSee('10.000 ₫');
        $this->assertStringContainsString(",10000\n", $this->get(route('admin.finance.transactions.export'))->streamedContent());

        // Payout history outlives a deleted order.
        $first->delete();
        $this->assertSame(10000, (int) $payout->incomes()->sum('share_amount'));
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
