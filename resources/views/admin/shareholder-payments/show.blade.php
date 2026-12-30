@extends('layouts.admin')

@section('title', 'Thanh toán ' . $payment->transferNote())

@section('content')
    <div class="max-w-3xl bg-white rounded-2xl shadow-soft border border-slate-100 p-6 grid gap-8 md:grid-cols-2">
        <dl class="space-y-3 text-sm">
            <div><dt class="text-slate-400">Người nhận</dt><dd class="font-semibold">{{ $payment->shareholder->name }}</dd></div>
            <div><dt class="text-slate-400">Ngân hàng</dt><dd class="font-semibold">{{ $payment->bank_name }}</dd></div>
            <div><dt class="text-slate-400">Số tài khoản</dt><dd class="font-semibold">{{ $payment->bank_account }}</dd></div>
            @if ($payment->percentage !== null)
                <div><dt class="text-slate-400">Kỳ doanh thu</dt><dd class="font-semibold">{{ $payment->periodLabel() }}</dd></div>
                <div><dt class="text-slate-400">Tỷ lệ chia</dt><dd class="font-semibold">{{ $payment->percentageLabel() }} của {{ number_format($payment->revenue_base, 0, ',', '.') }} ₫</dd></div>
            @endif
            <div><dt class="text-slate-400">Số tiền</dt><dd class="text-2xl font-extrabold">{{ number_format($payment->amount, 0, ',', '.') }} ₫</dd></div>
            <div><dt class="text-slate-400">Nội dung chuyển khoản</dt><dd class="font-semibold">{{ $payment->transferNote() }}</dd></div>
        </dl>

        @if (! $payment->isPaid())
            <div class="space-y-4">
                <div class="flex justify-center">{!! $qr !!}</div>
                <p class="text-sm text-slate-500">Quét bằng ứng dụng ngân hàng và kiểm tra tên chủ tài khoản trước khi chuyển. Chỉ xác nhận sau khi ngân hàng báo thành công.</p>
                <form method="POST" action="{{ route('admin.shareholder-payments.confirm', $payment) }}" class="space-y-3">
                    @csrf
                    <input name="transaction_ref" maxlength="100" placeholder="Mã giao dịch ngân hàng (không bắt buộc)" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                    <label class="flex gap-2 text-sm"><input type="checkbox" name="transferred" value="1" required> Tôi đã chuyển tiền thành công</label>
                    <button class="w-full px-4 py-3 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Xác nhận và gửi email</button>
                </form>
                <form method="POST" action="{{ route('admin.shareholder-payments.destroy', $payment) }}" onsubmit="return confirm('Hủy khoản này?');">
                    @csrf @method('DELETE')
                    <button class="text-sm text-rose-600">Hủy khoản thanh toán</button>
                </form>
            </div>
        @else
            <div class="space-y-3 text-sm">
                <div class="text-emerald-700 font-semibold"><i class="fa-solid fa-circle-check mr-1"></i> Đã thanh toán {{ $payment->paid_at->format('d/m/Y H:i') }}</div>
                @if ($payment->transaction_ref) <div>Mã giao dịch: {{ $payment->transaction_ref }}</div> @endif
                <div>Email cổ đông: {{ $payment->shareholder_notified_at ? 'đã gửi' : 'chưa gửi được' }}</div>
                <div>Email admin: {{ $payment->admin_notified_at ? 'đã gửi' : 'chưa gửi được' }}</div>
                @if (! $payment->shareholder_notified_at || ! $payment->admin_notified_at)
                    <form method="POST" action="{{ route('admin.shareholder-payments.resend', $payment) }}">
                        @csrf
                        <button class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold">Gửi lại email</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <div class="mt-6 max-w-3xl bg-white rounded-2xl shadow-soft border border-slate-100 overflow-x-auto">
        <h2 class="px-5 py-4 font-bold">Giao dịch PayOS được chia ({{ $incomes->total() }})</h2>
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr><th class="px-5 py-3">Mã đơn</th><th class="px-5 py-3">Thanh toán lúc</th><th class="px-5 py-3 text-right">Số tiền đơn</th><th class="px-5 py-3 text-right">Phần chia</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($incomes as $income)
                    <tr>
                        <td class="px-5 py-3">
                            @if ($income->payos_payment_id)
                                <a href="{{ route('admin.finance.show', $income->payos_payment_id) }}" class="font-semibold text-indigo-700">#{{ $income->order_code }}</a>
                            @else
                                #{{ $income->order_code }} <span class="text-slate-400">(đơn đã bị xóa)</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">{{ $income->paid_at->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap">{{ number_format($income->income_amount, 0, ',', '.') }} ₫</td>
                        <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap font-semibold">{{ number_format($income->share_amount, 0, ',', '.') }} ₫</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">Khoản này được tạo trước khi liên kết giao dịch PayOS.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4 max-w-3xl">{{ $incomes->links() }}</div>
@endsection
