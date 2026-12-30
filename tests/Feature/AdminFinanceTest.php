<?php

namespace Tests\Feature;

use App\Models\PayosPayment;
use App\Models\Shareholder;
use App\Models\User;
use App\Services\FinanceReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Laravolt\Avatar\Facade as Avatar;
use Tests\TestCase;

class AdminFinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        // The admin header draws an avatar, which needs ext-gd; not under test here.
        Avatar::shouldReceive('create->setDimension->setFontSize->toBase64')->andReturn('data:,');
        // No credentials: a sync must fail locally instead of calling PayOS.
        config(['payos.client_id' => null, 'payos.api_key' => null, 'payos.checksum_key' => null]);
        Carbon::setTestNow('2026-12-30 12:00:00');
    }

    private function admin(bool $isAdmin = true): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => $isAdmin])->save();

        return $user;
    }

    private function payment(array $attributes = []): PayosPayment
    {
        static $code = 1000;

        return PayosPayment::create($attributes + [
            'user_id' => User::factory()->create()->id,
            'order_code' => ++$code,
            'amount' => 49000,
            'status' => PayosPayment::STATUS_PAID,
            'paid_at' => now(),
            'meta' => ['plan' => 'vip_month'],
        ]);
    }

    private function payout(int $amount, Carbon $paidAt): void
    {
        $shareholder = Shareholder::create([
            'name' => 'A', 'bank_name' => 'Vietcombank', 'bank_bin' => '970436',
            'bank_account' => '123', 'email' => 'a@example.com',
        ]);
        $shareholder->payments()->create([
            'amount' => $amount, 'bank_name' => 'Vietcombank', 'bank_bin' => '970436',
            'bank_account' => '123', 'status' => 'paid', 'paid_at' => $paidAt,
        ]);
    }

    public function test_report_counts_only_paid_money_and_keeps_a_running_balance(): void
    {
        $this->payment(['amount' => 199000, 'paid_at' => now()->subDays(10), 'meta' => ['plan' => 'standard']]); // before the range
        $this->payment(['paid_at' => now()->subDays(2)]);
        $this->payment(['amount' => 19000]);
        $this->payment(['status' => PayosPayment::STATUS_PENDING, 'paid_at' => null]);
        $this->payout(30000, now()->subDay());

        $finance = app(FinanceReportService::class);
        $from = now()->subDays(6)->startOfDay();
        $report = $finance->report($from, now()->endOfDay());

        $this->assertSame(68000, $report['moneyIn']);
        $this->assertSame(30000, $report['moneyOut']);
        $this->assertSame(199000, $report['opening']);
        $this->assertSame(237000, $report['closing']);
        $this->assertSame(199000, $report['previousIn']);
        $this->assertCount(7, $report['rows']);
        $this->assertSame(237000, end($report['rows'])['balance']);
        $this->assertSame(1, $finance->statusBreakdown($from, now()->endOfDay())['pending']['count']);
        $this->assertSame(68000, $finance->revenueByPlan($from, now()->endOfDay())->sum('total'));

        $yearly = $finance->report(Carbon::parse('2026-01-01'), now()->endOfDay());
        $this->assertTrue($yearly['monthly']);
        $this->assertCount(12, $yearly['rows']);
    }

    public function test_pages_filters_and_exports(): void
    {
        $paid = $this->payment();
        $paid->user->update(['name' => '=cmd']);
        $underpaid = $this->payment([
            'status' => PayosPayment::STATUS_FAILED, 'paid_at' => null,
            'meta' => ['plan' => 'vip_week', 'reason' => 'underpaid', 'webhook' => ['data' => ['amount' => 1000]]],
        ]);
        $this->actingAs($this->admin());

        foreach (['7d', '30d', 'month', 'year', 'all'] as $range) {
            $this->get(route('admin.finance.index', ['range' => $range]))->assertOk()->assertSee('49.000 ₫');
        }
        $this->get(route('admin.finance.index', ['range' => 'custom']))->assertSessionHasErrors(['from', 'to']);
        $this->get(route('admin.finance.index'))->assertSee('1 đơn chuyển thiếu tiền');

        $this->get(route('admin.finance.transactions', ['plan' => 'vip_week']))
            ->assertOk()->assertSee('#' . $underpaid->order_code)->assertDontSee('#' . $paid->order_code);
        $this->get(route('admin.finance.transactions', ['q' => $paid->order_code, 'status' => 'paid']))
            ->assertOk()->assertSee('#' . $paid->order_code)->assertDontSee('#' . $underpaid->order_code);
        $this->get(route('admin.finance.show', $underpaid))->assertOk()->assertSee('1.000 ₫');

        $csv = $this->get(route('admin.finance.transactions.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=cmd", $csv);
        $this->assertStringContainsString('Số dư đầu kỳ', $this->get(route('admin.finance.export'))->streamedContent());
    }

    public function test_an_empty_database_still_renders(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.finance.index', ['range' => 'all']))->assertOk();
        $this->get(route('admin.finance.transactions'))->assertOk();
    }

    public function test_non_admins_are_blocked(): void
    {
        $this->actingAs($this->admin(false))->get(route('admin.finance.index'))->assertForbidden();
    }

    public function test_sync_failures_are_reported_and_change_nothing(): void
    {
        $pending = $this->payment(['status' => PayosPayment::STATUS_PENDING, 'paid_at' => null]);
        $this->actingAs($this->admin());

        $this->post(route('admin.finance.sync', $pending))->assertSessionHas('error');
        $this->post(route('admin.finance.sync-pending'))->assertSessionHas('error');
        $this->assertSame(PayosPayment::STATUS_PENDING, $pending->refresh()->status);

        // The scheduled command calls the same method.
        $this->assertSame(0, Artisan::call('payos:sync-pending'));
    }

    public function test_public_cancel_url_cannot_erase_revenue(): void
    {
        $paid = $this->payment();

        $this->get(route('payos.cancel', ['orderCode' => $paid->order_code]))->assertRedirect();

        $this->assertSame(PayosPayment::STATUS_PAID, $paid->refresh()->status);
    }
}
