<?php

namespace App\Http\Controllers;

use App\Models\PayosPayment;
use App\Services\PayosNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PayOS\Exceptions\WebhookException;
use PayOS\Models\V2\PaymentRequests\CreatePaymentLinkRequest;
use PayOS\Models\V2\PaymentRequests\PaymentLinkStatus;
use PayOS\PayOS;

class PayOSController extends Controller
{
    public function createStandard(Request $request)
    {
        $user = $request->user();

        $planKey = $request->input('plan', 'vip_month');

        // Chặn nếu người dùng đang có gói cao hơn
        if ($user && $user->isStandard()) {
            $tierWeight = ['vip_week' => 1, 'vip_month' => 2, 'standard' => 3];
            $currentWeight = $tierWeight[$user->subscription_plan] ?? 0;
            $targetWeight = $tierWeight[$planKey] ?? 1;

            if ($targetWeight < $currentWeight) {
                return redirect()->back()->withErrors([
                    'message' => 'Bạn đang sử dụng gói cao hơn, không thể mua gói này.',
                ]);
            }
        }

        $plans = config('payos.plans', []);
        $planConfig = $plans[$planKey] ?? $plans['standard'] ?? [
            'amount' => config('payos.standard_amount', 100000),
            'days' => null,
            'name' => 'Kỳ Thủ Standard',
            'description' => 'VIP',
        ];

        $amount = (int) ($planConfig['amount'] ?? config('payos.standard_amount', 100000));
        $planDesc = $planConfig['description'] ?? 'VIP';

        try {
            $client = $this->makeClient();
        } catch (\Throwable $e) {
            Log::error('PayOS configuration error', ['message' => $e->getMessage()]);

            return redirect()->back()->withErrors([
                'message' => 'Không thể kết nối PayOS. Vui lòng thử lại sau ít phút.',
            ]);
        }

        $orderCode = $this->generateOrderCode();
        $safeName = preg_replace('/[^a-zA-Z0-9]/', '', $user->name ?: 'user');
        $baseDescription = $planDesc . '-' . substr($safeName, 0, 10);
        $description = Str::limit($baseDescription, 25, '');

        try {
            $paymentRequest = new CreatePaymentLinkRequest(
                orderCode: $orderCode,
                amount: $amount,
                description: $description,
                returnUrl: config('payos.return_url'),
                cancelUrl: config('payos.cancel_url')
            );

            $link = $client->paymentRequests->create($paymentRequest);
        } catch (\Throwable $e) {
            Log::error('PayOS create payment failed', [
                'order_code' => $orderCode,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->withErrors([
                'message' => 'Không tạo được liên kết thanh toán, vui lòng thử lại sau.',
            ]);
        }

        $payment = PayosPayment::create([
            'user_id' => $user->id,
            'order_code' => $orderCode,
            'amount' => $amount,
            'status' => PayosPayment::STATUS_PENDING,
            'description' => $description,
            'payment_link_id' => $link->paymentLinkId ?? null,
            'checkout_url' => $link->checkoutUrl ?? null,
            'meta' => [
                'plan' => $planKey,
                'status' => $link->status->value ?? null,
                'qr_code' => $link->qrCode ?? null,
            ],
        ]);

        app(PayosNotificationService::class)->notify($payment, PayosPayment::STATUS_PENDING);

        return redirect()->away($link->checkoutUrl);
    }

    public function handleReturn(Request $request)
    {
        $orderCode = $request->get('orderCode');

        if (!$orderCode) {
            return redirect('/ho-so-cua-toi')->withErrors([
                'message' => 'Không tìm thấy mã đơn hàng để kiểm tra.',
            ]);
        }

        $payment = PayosPayment::where('order_code', $orderCode)->first();

        if ($payment) {
            $payment = $this->syncPaymentStatus($payment);

            if ($payment->status === PayosPayment::STATUS_PAID) {
                return redirect(localized_url('app.vip') ?? '/vip')->with('success', 'Thanh toán thành công! Gói VIP đã được kích hoạt.');
            }

            if ($payment->status === PayosPayment::STATUS_CANCELLED) {
                return redirect(localized_url('app.vip') ?? '/vip')->withErrors([
                    'message' => 'Giao dịch đã bị huỷ.',
                ]);
            }

            if ($payment->status === PayosPayment::STATUS_FAILED) {
                return redirect(localized_url('app.vip') ?? '/vip')->withErrors([
                    'message' => 'Thanh toán chưa thành công. Vui lòng thử lại.',
                ]);
            }

            return redirect(localized_url('app.vip') ?? '/vip')->with('status', 'Thanh toán đang được xác nhận. Vui lòng chờ trong giây lát.');
        }

        return redirect(localized_url('app.vip') ?? '/vip')->withErrors([
            'message' => 'Không tìm thấy giao dịch tương ứng.',
        ]);
    }

    public function handleCancel(Request $request)
    {
        $orderCode = $request->get('orderCode');

        if ($orderCode) {
            $payment = PayosPayment::where('order_code', $orderCode)->first();
            // This URL is public, so it must never overwrite a paid (or failed) order.
            if ($payment && in_array($payment->status, [PayosPayment::STATUS_PENDING, PayosPayment::STATUS_CANCELLED], true)) {
                if ($payment->status !== PayosPayment::STATUS_CANCELLED) {
                    $payment->update([
                        'status' => PayosPayment::STATUS_CANCELLED,
                    ]);
                }
                app(PayosNotificationService::class)->notify($payment, PayosPayment::STATUS_CANCELLED);
            }
        }

        return redirect(localized_url('app.vip') ?? '/vip')->withErrors([
            'message' => 'Bạn đã huỷ giao dịch thanh toán.',
        ]);
    }

    public function webhook(Request $request)
    {
        try {
            $client = $this->makeClient();
        } catch (\Throwable $e) {
            Log::error('PayOS configuration error', ['message' => $e->getMessage()]);

            return response()->json(['message' => 'Configuration error'], 500);
        }

        try {
            $webhookData = $client->webhooks->verify($request->all());
        } catch (WebhookException $e) {
            Log::warning('PayOS webhook signature invalid', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'Invalid signature'], 400);
        } catch (\Throwable $e) {
            Log::error('PayOS webhook unexpected error', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'Unexpected error'], 500);
        }

        $payment = PayosPayment::where('order_code', $webhookData->orderCode ?? null)->first();

        if (!$payment) {
            Log::warning('PayOS webhook order not found', ['order_code' => $webhookData->orderCode ?? null]);

            return response()->json(['message' => 'Order not found'], 404);
        }

        if ((int) $webhookData->amount < $payment->amount) {
            $payment->update([
                'status' => PayosPayment::STATUS_FAILED,
                'meta' => $this->mergeMeta($payment, [
                    'webhook' => $request->all(),
                    'reason' => 'underpaid',
                ]),
            ]);

            app(PayosNotificationService::class)->notify($payment, PayosPayment::STATUS_FAILED);

            return response()->json(['message' => 'Amount mismatch'], 400);
        }

        $this->markPaymentAsPaid(
            $payment,
            Carbon::parse($webhookData->transactionDateTime ?? now()),
            $webhookData->paymentLinkId ?? null,
            ['webhook' => $request->all()]
        );

        return response()->json(['message' => 'Webhook processed']);
    }

    private function generateOrderCode(): int
    {
        do {
            // PayOS yêu cầu order_code <= 9007199254740991, nên chỉ dùng timestamp (10 số) + 3 số ngẫu nhiên
            $candidate = (int) (now()->timestamp . random_int(100, 999));
        } while (PayosPayment::where('order_code', $candidate)->exists());

        return $candidate;
    }

    private function makeClient(): PayOS
    {
        return new PayOS(
            config('payos.client_id'),
            config('payos.api_key'),
            config('payos.checksum_key'),
            config('payos.partner_code')
        );
    }

    // Public: also used by the payos:sync-pending command and the admin Finance panel.
    public function syncPaymentStatus(PayosPayment $payment, bool &$failed = false): PayosPayment
    {
        if ($payment->status === PayosPayment::STATUS_PAID) {
            return $payment;
        }

        try {
            $client = $this->makeClient();
            $paymentLink = $client->paymentRequests->get($payment->order_code);

            if ($paymentLink->status === PaymentLinkStatus::PAID) {
                $transaction = $paymentLink->transactions[0] ?? null;

                $this->markPaymentAsPaid(
                    $payment,
                    Carbon::parse($transaction->transactionDateTime ?? now()),
                    $paymentLink->id ?? null,
                    ['sync' => $paymentLink]
                );
            } elseif (in_array($paymentLink->status, [PaymentLinkStatus::CANCELLED, PaymentLinkStatus::EXPIRED, PaymentLinkStatus::FAILED], true)) {
                $isNewCancellation = ($payment->status !== PayosPayment::STATUS_CANCELLED);
                $payment->update([
                    'status' => PayosPayment::STATUS_CANCELLED,
                    'meta' => $this->mergeMeta($payment, ['sync' => $paymentLink]),
                ]);
                if ($isNewCancellation) {
                    app(PayosNotificationService::class)->notify($payment, PayosPayment::STATUS_CANCELLED);
                }
            }
        } catch (\Throwable $e) {
            $failed = true;
            Log::error('PayOS sync payment failed', [
                'order_code' => $payment->order_code,
                'error' => $e->getMessage(),
            ]);
        }

        return $payment->refresh();
    }

    private function markPaymentAsPaid(PayosPayment $payment, Carbon $paidAt, ?string $paymentLinkId = null, array $meta = []): void
    {
        if ($payment->status === PayosPayment::STATUS_PAID) {
            return;
        }

        $payment->update([
            'status' => PayosPayment::STATUS_PAID,
            'payment_link_id' => $paymentLinkId ?? $payment->payment_link_id,
            'paid_at' => $paidAt,
            'meta' => $this->mergeMeta($payment, $meta),
        ]);

        $payment->user?->activateStandard(
            isset($payment->meta['plan']) && isset(config('payos.plans')[$payment->meta['plan']]['days']) && config('payos.plans')[$payment->meta['plan']]['days']
                ? Carbon::now()->addDays(config('payos.plans')[$payment->meta['plan']]['days'])
                : null,
            $payment->meta['plan'] ?? 'standard'
        );

        app(PayosNotificationService::class)->notify($payment, PayosPayment::STATUS_PAID);
    }

    private function mergeMeta(PayosPayment $payment, array $newMeta): array
    {
        $current = $payment->meta ?? [];

        if (!is_array($current)) {
            $current = [];
        }

        return array_merge($current, $newMeta);
    }
}
