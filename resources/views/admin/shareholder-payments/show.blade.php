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
@endsection
