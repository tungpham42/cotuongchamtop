@extends('layouts.admin')

@section('title', 'Giao dịch PayOS')

@section('content')
    @include('admin.finance.nav')

    @php($field = 'rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white')

    <form method="GET" action="{{ route('admin.finance.transactions') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Mã đơn, tên hoặc email" class="{{ $field }} flex-1 min-w-[12rem]">
        <select name="status" aria-label="Trạng thái" class="{{ $field }}">
            <option value="">Mọi trạng thái</option>
            @foreach (\App\Http\Controllers\AdminFinanceController::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="plan" aria-label="Gói" class="{{ $field }}">
            <option value="">Mọi gói</option>
            @foreach (config('payos.plans', []) as $key => $plan)
                <option value="{{ $key }}" @selected(request('plan') === $key)>{{ $plan['name'] }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" aria-label="Tạo từ ngày" class="{{ $field }}">
        <input type="date" name="to" value="{{ request('to') }}" aria-label="Tạo đến ngày" class="{{ $field }}">
        <button class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold">Lọc</button>
        <a href="{{ route('admin.finance.transactions.export', request()->query()) }}" class="{{ $field }} font-semibold"><i class="fa-solid fa-file-csv mr-1"></i> CSV</a>
    </form>

    <p class="mb-3 text-sm text-slate-500">{{ $payments->total() }} giao dịch · tổng giá trị đơn <b class="text-slate-900">{{ number_format($filteredTotal, 0, ',', '.') }} ₫</b></p>

    <div class="bg-white rounded-2xl shadow-soft border border-slate-100 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr><th class="px-5 py-3">Mã đơn</th><th class="px-5 py-3">Người dùng</th><th class="px-5 py-3">Gói</th><th class="px-5 py-3 text-right">Số tiền</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3">Tạo lúc</th><th class="px-5 py-3">Thanh toán lúc</th><th class="px-5 py-3 text-right">Đã chia cổ đông</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($payments as $payment)
                    <tr>
                        <td class="px-5 py-3"><a href="{{ route('admin.finance.show', $payment) }}" class="font-semibold text-indigo-700">#{{ $payment->order_code }}</a></td>
                        <td class="px-5 py-3">{{ $payment->user?->name ?? '—' }}<div class="text-xs text-slate-400">{{ $payment->user?->email }}</div></td>
                        <td class="px-5 py-3">{{ config('payos.plans')[$payment->meta['plan'] ?? 'standard']['name'] ?? ($payment->meta['plan'] ?? '—') }}</td>
                        <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap">{{ number_format($payment->amount, 0, ',', '.') }} ₫</td>
                        <td class="px-5 py-3">@include('admin.finance.status', ['status' => $payment->status])</td>
                        <td class="px-5 py-3 whitespace-nowrap">{{ $payment->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3 whitespace-nowrap">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap">{{ $payment->shares_sum_share_amount === null ? '—' : number_format($payment->shares_sum_share_amount, 0, ',', '.') . ' ₫' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-10 text-center text-slate-400">Không có giao dịch nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
