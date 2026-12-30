@extends('layouts.admin')

@section('title', 'Giao dịch #' . $payment->order_code)

@section('content')
    @include('admin.finance.nav')

    @php($webhook = $payment->meta['webhook']['data'] ?? [])

    <div class="max-w-3xl bg-white rounded-2xl shadow-soft border border-slate-100 p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            @include('admin.finance.status', ['status' => $payment->status])
            @if ($payment->status !== \App\Models\PayosPayment::STATUS_PAID)
                <form method="POST" action="{{ route('admin.finance.sync', $payment) }}">
                    @csrf
                    <button class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold"><i class="fa-solid fa-rotate mr-1"></i> Đối soát với PayOS</button>
                </form>
            @endif
        </div>
        <dl class="grid gap-4 sm:grid-cols-2 text-sm">
            <div><dt class="text-slate-400">Số tiền đơn</dt><dd class="text-2xl font-extrabold">{{ number_format($payment->amount, 0, ',', '.') }} ₫</dd></div>
            <div><dt class="text-slate-400">Người dùng</dt><dd class="font-semibold">{{ $payment->user?->name ?? '—' }}<br><span class="font-normal text-slate-500">{{ $payment->user?->email }}</span></dd></div>
            <div><dt class="text-slate-400">Gói</dt><dd class="font-semibold">{{ $payment->meta['plan'] ?? 'standard' }}</dd></div>
            <div><dt class="text-slate-400">Nội dung</dt><dd class="font-semibold">{{ $payment->description ?? '—' }}</dd></div>
            <div><dt class="text-slate-400">Tạo lúc</dt><dd class="font-semibold">{{ $payment->created_at?->format('d/m/Y H:i:s') }}</dd></div>
            <div><dt class="text-slate-400">Thanh toán lúc</dt><dd class="font-semibold">{{ $payment->paid_at?->format('d/m/Y H:i:s') ?? '—' }}</dd></div>
            <div><dt class="text-slate-400">Mã liên kết PayOS</dt><dd class="font-semibold break-all">{{ $payment->payment_link_id ?? '—' }}</dd></div>
            <div><dt class="text-slate-400">Mã giao dịch ngân hàng</dt><dd class="font-semibold">{{ $webhook['reference'] ?? '—' }}</dd></div>
            @if (($payment->meta['reason'] ?? null) === 'underpaid')
                <div class="sm:col-span-2 text-rose-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Chuyển thiếu tiền: nhận {{ number_format((int) ($webhook['amount'] ?? 0), 0, ',', '.') }} ₫.</div>
            @endif
        </dl>
    </div>
@endsection
