<div class="bg-white rounded-2xl shadow-soft border border-slate-100 overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-100 text-sm">
        <thead class="bg-slate-50 text-left text-slate-500">
            <tr><th class="px-5 py-3">Mã</th><th class="px-5 py-3">Cổ đông</th><th class="px-5 py-3">Kỳ doanh thu</th><th class="px-5 py-3 text-right">Giao dịch PayOS</th><th class="px-5 py-3 text-right">Tỷ lệ chia</th><th class="px-5 py-3 text-right">Số tiền</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3">Ngày thanh toán</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($payments as $payment)
                <tr>
                    <td class="px-5 py-4"><a href="{{ route('admin.shareholder-payments.show', $payment) }}" class="font-semibold text-indigo-700">{{ $payment->transferNote() }}</a></td>
                    <td class="px-5 py-4">{{ $payment->shareholder->name }}</td>
                    <td class="px-5 py-4 whitespace-nowrap">{{ $payment->periodLabel() }}</td>
                    <td class="px-5 py-4 text-right tabular-nums">{{ $payment->incomes_count ?: '—' }}</td>
                    <td class="px-5 py-4 text-right tabular-nums">{{ $payment->percentageLabel() }}</td>
                    <td class="px-5 py-4 text-right tabular-nums whitespace-nowrap">{{ number_format($payment->amount, 0, ',', '.') }} ₫</td>
                    <td class="px-5 py-4">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $payment->isPaid() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $payment->isPaid() ? 'Đã thanh toán' : 'Chờ thanh toán' }}</span>
                    </td>
                    <td class="px-5 py-4">{{ $payment->paid_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-10 text-center text-slate-400">Chưa có khoản thanh toán nào.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $payments->links() }}</div>
