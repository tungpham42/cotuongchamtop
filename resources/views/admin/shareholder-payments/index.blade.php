@extends('layouts.admin')

@section('title', 'Thanh toán cổ đông')

@section('content')
    @include('admin.finance.nav')

    @php
        $field = 'mt-1 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm';
    @endphp

    <form id="payoutForm" method="POST" action="{{ route('admin.shareholder-payments.store') }}" data-quote-url="{{ route('admin.shareholder-payments.quote') }}" class="mb-6 bg-white rounded-2xl shadow-soft border border-slate-100 p-5">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <label class="block text-sm font-semibold">Cổ đông
                <select name="shareholder_id" required class="{{ $field }}">
                    <option value="">Chọn cổ đông</option>
                    @foreach ($shareholders as $shareholder)
                        <option value="{{ $shareholder->id }}" @selected($selected === $shareholder->id)>{{ $shareholder->name }} ({{ $shareholder->bank_name }}, {{ $shareholder->bank_account }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold">Mã đơn PayOS
                <input type="text" inputmode="numeric" pattern="[0-9]+" name="order_code" list="paidOrders" value="{{ $orderCode }}" required autocomplete="off" placeholder="Nhập hoặc chọn mã đơn" class="{{ $field }}">
                <datalist id="paidOrders">
                    @foreach ($recentOrders as $order)
                        <option value="{{ $order->order_code }}">{{ number_format($order->amount, 0, ',', '.') }} ₫, {{ $order->paid_at?->format('d/m/Y H:i') }}</option>
                    @endforeach
                </datalist>
            </label>
            <label class="block text-sm font-semibold">Tỷ lệ chia (%)
                <input type="number" name="percentage" min="0.01" max="100" step="0.01" value="{{ old('percentage') }}" required class="{{ $field }}">
            </label>
        </div>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p id="payoutQuote" class="text-sm text-slate-500" aria-live="polite">Chọn cổ đông, mã đơn và tỷ lệ để xem số tiền sẽ chi.</p>
            <button class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold"><i class="fa-solid fa-qrcode mr-1"></i> Tạo mã VietQR</button>
        </div>
    </form>
    @foreach ($errors->all() as $error)
        <p class="mb-3 text-sm text-rose-600">{{ $error }}</p>
    @endforeach

    <p class="mb-4 text-sm text-slate-500">Tổng đã chi trả: <b class="text-slate-900">{{ number_format($totalPaid, 0, ',', '.') }} ₫</b></p>
    @include('admin.shareholder-payments.table')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('payoutForm');
    const output = document.getElementById('payoutQuote');
    const vnd = value => new Intl.NumberFormat('vi-VN').format(value) + ' ₫';
    let latest = 0;

    async function update() {
        const request = ++latest;
        const params = new URLSearchParams();
        for (const name of ['shareholder_id', 'order_code', 'percentage']) params.set(name, form.elements[name].value);
        if (!params.get('shareholder_id') || !params.get('order_code') || !params.get('percentage')) {
            output.textContent = 'Chọn cổ đông, mã đơn và tỷ lệ để xem số tiền sẽ chi.';
            return;
        }

        let text;
        try {
            const response = await fetch(form.dataset.quoteUrl + '?' + params, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            text = !response.ok
                ? data.message
                : 'Đơn #' + data.order_code + ': ' + vnd(data.revenue) + ' → Số tiền chi: ' + vnd(data.amount)
                    + ' · Còn có thể chia: ' + data.available.toLocaleString('vi-VN') + '%'
                    + (data.error ? '. ' + data.error : '');
        } catch (error) {
            text = 'Không tính được số tiền. Vui lòng thử lại.';
        }
        // Ignore an older answer that arrives after a newer one.
        if (request === latest) output.textContent = text;
    }

    form.addEventListener('change', update);
    update();
});
</script>
@endpush
