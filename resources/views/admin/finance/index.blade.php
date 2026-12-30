@extends('layouts.admin')

@section('title', 'Tài chính')

@section('content')
    @php
        $money = fn ($value) => number_format($value, 0, ',', '.') . ' ₫';
        $plansConfig = config('payos.plans', []);
        $links = array_sum(array_column($breakdown, 'count'));
        $query = ['range' => $range] + ($range === 'custom' ? ['from' => $from->toDateString(), 'to' => $to->toDateString()] : []);
        $card = 'bg-white rounded-2xl shadow-soft border border-slate-100 p-5';
    @endphp

    @include('admin.finance.nav')

    <div class="mb-6 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2 text-sm">
            @foreach (\App\Http\Controllers\AdminFinanceController::RANGES as $key => $label)
                <a href="{{ route('admin.finance.index', ['range' => $key]) }}" class="px-3 py-2 rounded-xl border {{ $range === $key ? 'border-indigo-600 bg-indigo-50 text-indigo-700 font-semibold' : 'border-slate-200 bg-white text-slate-600' }}">{{ $label }}</a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('admin.finance.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
            <input type="hidden" name="range" value="custom">
            <input type="date" name="from" value="{{ $from->toDateString() }}" required aria-label="Từ ngày" class="rounded-xl border border-slate-200 px-3 py-2">
            <span class="text-slate-400">–</span>
            <input type="date" name="to" value="{{ $to->toDateString() }}" required aria-label="Đến ngày" class="rounded-xl border border-slate-200 px-3 py-2">
            <button class="px-4 py-2 rounded-xl bg-slate-800 text-white font-semibold">Xem</button>
            <a href="{{ route('admin.finance.export', $query) }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white font-semibold"><i class="fa-solid fa-file-csv mr-1"></i> CSV</a>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-4">
        <div class="{{ $card }}">
            <div class="text-sm text-slate-500">Tiền vào (PayOS)</div>
            <div class="mt-1 text-2xl font-extrabold">{{ $money($report['moneyIn']) }}</div>
            <div class="mt-1 text-xs text-slate-400">
                @if ($range === 'all')
                    Toàn bộ thời gian
                @elseif ($report['changePct'] === null)
                    Kỳ trước chưa có doanh thu
                @else
                    <span class="font-semibold {{ $report['changePct'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $report['changePct'] >= 0 ? '▲' : '▼' }} {{ abs($report['changePct']) }}%</span> so với kỳ trước
                @endif
            </div>
        </div>
        <div class="{{ $card }}">
            <div class="text-sm text-slate-500">Tiền ra (chi cổ đông)</div>
            <div class="mt-1 text-2xl font-extrabold">{{ $money($report['moneyOut']) }}</div>
            <div class="mt-1 text-xs text-slate-400">
                @if ($report['moneyIn'])
                    Bằng {{ number_format($report['moneyOut'] / $report['moneyIn'] * 100, 1, ',', '.') }}% tiền vào ·
                @endif
                <a href="#payouts" class="text-indigo-700">{{ $payouts->count() }} khoản chi</a>
            </div>
        </div>
        <div class="{{ $card }}">
            <div class="text-sm text-slate-500">Dòng tiền ròng</div>
            <div class="mt-1 text-2xl font-extrabold {{ $report['net'] < 0 ? 'text-rose-700' : '' }}">{{ $money($report['net']) }}</div>
            <div class="mt-1 text-xs text-slate-400">Số dư lũy kế cuối kỳ: {{ $money($report['closing']) }}</div>
        </div>
        <div class="{{ $card }}">
            <div class="text-sm text-slate-500">Đơn đã thu</div>
            <div class="mt-1 text-2xl font-extrabold">{{ number_format($report['paidCount'], 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-slate-400">Trung bình {{ $money($report['average']) }} / đơn</div>
        </div>
    </div>
    <p class="mb-6 text-xs text-slate-400">Số dư lũy kế = tổng thu PayOS trừ tổng chi cổ đông được ghi trên website. Chưa gồm phí, hoàn tiền hay chi phí khác, nên có thể khác số dư ngân hàng.</p>

    <div class="grid gap-6 xl:grid-cols-2 mb-6">
        <div class="{{ $card }}">
            <h2 class="font-bold mb-3">Tiền vào / tiền ra theo {{ $report['monthly'] ? 'tháng' : 'ngày' }}</h2>
            <div class="h-72"><canvas id="flowChart" role="img" aria-label="Biểu đồ tiền vào và tiền ra, số liệu ở bảng bên dưới"></canvas></div>
        </div>
        <div class="{{ $card }}">
            <h2 class="font-bold mb-3">Số dư lũy kế</h2>
            <div class="h-72"><canvas id="balanceChart" role="img" aria-label="Biểu đồ số dư lũy kế, số liệu ở bảng bên dưới"></canvas></div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2 mb-6">
        <div class="{{ $card }}">
            <h2 class="font-bold mb-3">Doanh thu theo gói</h2>
            @forelse ($plans as $plan)
                <div class="mb-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <span>{{ $plansConfig[$plan['plan']]['name'] ?? $plan['plan'] }} <span class="text-slate-400">· {{ $plan['count'] }} đơn</span></span>
                        <span class="font-semibold tabular-nums">{{ $money($plan['total']) }}</span>
                    </div>
                    <div class="mt-1 h-2 rounded bg-slate-100"><div class="h-2 rounded" style="width: {{ $report['moneyIn'] ? round($plan['total'] / $report['moneyIn'] * 100, 1) : 0 }}%; background: #2a78d6"></div></div>
                </div>
            @empty
                <p class="text-sm text-slate-400">Chưa có doanh thu trong kỳ.</p>
            @endforelse
        </div>
        <div class="{{ $card }}">
            <h2 class="font-bold">Đơn tạo trong kỳ</h2>
            <p class="mb-3 text-xs text-slate-400">Tỷ lệ thanh toán thành công: {{ $links ? round($breakdown['paid']['count'] / $links * 100, 1) : 0 }}%</p>
            <table class="w-full text-sm">
                @foreach ($breakdown as $status => $item)
                    <tr class="border-t border-slate-100">
                        <td class="py-2">
                            <a href="{{ route('admin.finance.transactions', ['status' => $status, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">@include('admin.finance.status', ['status' => $status])</a>
                        </td>
                        <td class="py-2 text-right tabular-nums">{{ $item['count'] }} đơn</td>
                        <td class="py-2 text-right tabular-nums">{{ $money($item['total']) }}</td>
                    </tr>
                @endforeach
            </table>
            @if ($pendingCount)
                <form method="POST" action="{{ route('admin.finance.sync-pending') }}" class="mt-4 flex items-center justify-between gap-3">
                    @csrf
                    <span class="text-sm text-slate-500">{{ $pendingCount }} đơn đang chờ (mọi thời điểm)</span>
                    <button class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold"><i class="fa-solid fa-rotate mr-1"></i> Đối soát với PayOS</button>
                </form>
            @endif
            @if ($underpaidCount)
                <p class="mt-3 text-sm text-rose-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>
                    <a href="{{ route('admin.finance.transactions', ['status' => 'failed']) }}" class="underline">{{ $underpaidCount }} đơn chuyển thiếu tiền</a> cần kiểm tra thủ công; khoản này không tính vào doanh thu.
                </p>
            @endif
        </div>
    </div>

    <div id="payouts" class="mb-6 bg-white rounded-2xl shadow-soft border border-slate-100 overflow-x-auto">
        <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold">Tiền ra: chi cổ đông</h2>
                @if ($pendingPayouts)
                    <p class="text-xs text-amber-700">Đang chờ chuyển (mọi thời điểm, chưa tính vào tiền ra): {{ $money($pendingPayouts) }}</p>
                @endif
            </div>
            <a href="{{ route('admin.shareholder-payments.index') }}" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Tạo khoản chi</a>
        </div>
        <table class="min-w-full text-sm tabular-nums">
            <thead class="bg-slate-50 text-slate-500 text-left">
                <tr><th class="px-5 py-3">Mã</th><th class="px-5 py-3">Cổ đông</th><th class="px-5 py-3">Kỳ doanh thu</th><th class="px-5 py-3 text-right">Tỷ lệ chia</th><th class="px-5 py-3 text-right">Số tiền</th><th class="px-5 py-3 text-right">% tiền ra</th><th class="px-5 py-3">Ngày chi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($payouts as $payout)
                    <tr>
                        <td class="px-5 py-2.5"><a href="{{ route('admin.shareholder-payments.show', $payout) }}" class="font-semibold text-indigo-700">{{ $payout->transferNote() }}</a></td>
                        <td class="px-5 py-2.5">{{ $payout->shareholder->name }}</td>
                        <td class="px-5 py-2.5 whitespace-nowrap">{{ $payout->periodLabel() }}</td>
                        <td class="px-5 py-2.5 text-right">{{ $payout->percentageLabel() }}</td>
                        <td class="px-5 py-2.5 text-right whitespace-nowrap">{{ $money($payout->amount) }}</td>
                        <td class="px-5 py-2.5 text-right">{{ $report['moneyOut'] ? number_format($payout->amount / $report['moneyOut'] * 100, 1, ',', '.') : 0 }}%</td>
                        <td class="px-5 py-2.5 whitespace-nowrap">{{ $payout->paid_at->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">Chưa có khoản chi nào trong kỳ.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl shadow-soft border border-slate-100 overflow-auto max-h-[32rem]">
        <table class="min-w-full text-sm tabular-nums">
            <thead class="sticky top-0 bg-slate-50 text-slate-500">
                <tr><th class="px-5 py-3 text-left">{{ $report['monthly'] ? 'Tháng' : 'Ngày' }}</th><th class="px-5 py-3 text-right">Tiền vào</th><th class="px-5 py-3 text-right">Tiền ra</th><th class="px-5 py-3 text-right">Ròng</th><th class="px-5 py-3 text-right">Số dư lũy kế</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach (array_reverse($report['rows']) as $row)
                    <tr>
                        <td class="px-5 py-2.5">{{ $row['label'] }}</td>
                        <td class="px-5 py-2.5 text-right">{{ $money($row['in']) }}</td>
                        <td class="px-5 py-2.5 text-right">{{ $money($row['out']) }}</td>
                        <td class="px-5 py-2.5 text-right {{ $row['net'] < 0 ? 'text-rose-700' : '' }}">{{ $money($row['net']) }}</td>
                        <td class="px-5 py-2.5 text-right font-semibold">{{ $money($row['balance']) }}</td>
                    </tr>
                @endforeach
                <tr class="bg-slate-50"><td class="px-5 py-2.5" colspan="4">Số dư đầu kỳ</td><td class="px-5 py-2.5 text-right font-semibold">{{ $money($report['opening']) }}</td></tr>
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = @json($report['rows']);
    const labels = rows.map(row => row.label);
    const vnd = value => new Intl.NumberFormat('vi-VN').format(value) + ' ₫';
    const options = (legend) => ({
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: legend, position: 'bottom' },
            tooltip: { callbacks: { label: ctx => ctx.dataset.label + ': ' + vnd(ctx.parsed.y) } },
        },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, ticks: { callback: value => new Intl.NumberFormat('vi-VN', { notation: 'compact' }).format(value) } },
        },
    });

    new Chart(document.getElementById('flowChart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                { label: 'Tiền vào', data: rows.map(row => row.in), backgroundColor: '#2a78d6', borderRadius: 4 },
                { label: 'Tiền ra', data: rows.map(row => row.out), backgroundColor: '#eb6834', borderRadius: 4 },
            ],
        },
        options: options(true),
    });

    new Chart(document.getElementById('balanceChart'), {
        type: 'line',
        data: {
            labels,
            datasets: [{ label: 'Số dư lũy kế', data: rows.map(row => row.balance), borderColor: '#2a78d6', backgroundColor: '#2a78d6', borderWidth: 2, pointRadius: rows.length > 31 ? 0 : 3, pointHitRadius: 12 }],
        },
        options: options(false),
    });
});
</script>
@endpush
