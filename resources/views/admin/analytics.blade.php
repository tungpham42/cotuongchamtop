@extends('layouts.admin')

@section('title', 'Analytics')

@section('content')
<div class="space-y-6">
    <div class="fade-up flex flex-wrap items-center justify-between gap-4 bg-white rounded-2xl shadow-soft border border-slate-100 px-5 py-4">
        <div>
            <div class="text-sm font-bold text-slate-800">Site traffic</div>
            <div class="text-xs text-slate-400">
                @if ($report)
                    {{ $report['from']->format('d M Y H:i') }} &rarr; {{ $report['to']->format('d M Y H:i') }}
                    &middot; {{ number_format($online) }} online in the last 5 minutes
                @else
                    First-party, cookie-free tracking
                @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($periods as $key => $label)
                <a href="{{ route('admin.analytics', ['period' => $key]) }}"
                   class="px-4 py-2 rounded-xl text-sm font-semibold border transition
                   {{ $period === $key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    @if (! $report)
        <div class="rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3.5 text-sm font-semibold text-rose-800 shadow-sm">
            Analytics data could not be loaded. Run <code>php artisan migrate</code>, then check the application log.
        </div>
    @else
        @php
            $duration = sprintf('%d:%02d', intdiv($report['avgDuration'], 60), $report['avgDuration'] % 60);
            $cards = [
                ['key' => 'visitors', 'label' => 'Unique Visitors', 'icon' => 'fa-users', 'tone' => 'bg-sky-500/10 text-sky-600', 'value' => number_format($report['visitors'])],
                ['key' => 'pageviews', 'label' => 'Page Views', 'icon' => 'fa-eye', 'tone' => 'bg-fuchsia-500/10 text-fuchsia-600', 'value' => number_format($report['pageviews'])],
                ['key' => 'sessions', 'label' => 'Sessions', 'icon' => 'fa-arrow-trend-up', 'tone' => 'bg-indigo-500/10 text-indigo-600', 'value' => number_format($report['sessions'])],
                ['key' => 'viewsPerVisit', 'label' => 'Views per Visitor', 'icon' => 'fa-layer-group', 'tone' => 'bg-emerald-500/10 text-emerald-600', 'value' => number_format($report['viewsPerVisit'], 1)],
                ['key' => 'bounceRate', 'label' => 'Bounce Rate', 'icon' => 'fa-right-from-bracket', 'tone' => 'bg-rose-500/10 text-rose-600', 'value' => number_format($report['bounceRate'], 1) . '%', 'lowerIsBetter' => true],
                ['key' => 'avgDuration', 'label' => 'Avg. Duration', 'icon' => 'fa-stopwatch', 'tone' => 'bg-amber-500/10 text-amber-600', 'value' => $duration],
            ];
        @endphp

        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
            @foreach ($cards as $card)
                @php
                    $change = $report['comparison'][$card['key']]['change'];
                    $good = ($card['lowerIsBetter'] ?? false) ? $change < 0 : $change > 0;
                @endphp
                <div class="fade-up bg-white rounded-2xl shadow-soft border border-slate-100 p-4">
                    <div class="w-9 h-9 rounded-xl {{ $card['tone'] }} flex items-center justify-center mb-3">
                        <i class="fa-solid {{ $card['icon'] }} text-sm"></i>
                    </div>
                    <div class="text-2xl font-extrabold text-slate-900 leading-tight">{{ $card['value'] }}</div>
                    <div class="text-xs font-semibold text-slate-400 mt-1">{{ $card['label'] }}</div>
                    <div class="text-xs font-bold mt-1 {{ ! $change ? 'text-slate-400' : ($good ? 'text-emerald-600' : 'text-rose-600') }}">
                        {{ $change === null ? '—' : ($change > 0 ? '+' : '') . $change . '%' }}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="fade-up bg-white rounded-2xl shadow-soft border border-slate-100 p-6">
            <h2 class="text-sm font-extrabold text-slate-800 mb-4">Traffic</h2>
            <div class="h-72"><canvas id="analyticsTraffic"></canvas></div>
        </div>

        @php
            $tables = [
                ['title' => 'Top Pages', 'head' => ['Page', 'Views', 'Visitors'], 'rows' => $report['topPages']->map(fn ($r) => [$r->url, $r->pageviews, $r->visitors])],
                ['title' => 'Sources', 'head' => ['Source', 'Views', 'Visitors'], 'rows' => $report['topSources']->map(fn ($r) => [$r->source, $r->pageviews, $r->visitors])],
                ['title' => 'Devices', 'head' => ['Device', 'Visitors'], 'rows' => $report['topDevices']->map(fn ($r) => [$r->label, $r->count])],
                ['title' => 'Browsers', 'head' => ['Browser', 'Events'], 'rows' => $report['topBrowsers']->map(fn ($r) => [$r->label, $r->count])],
                ['title' => 'Operating Systems', 'head' => ['System', 'Events'], 'rows' => $report['topOs']->map(fn ($r) => [$r->label, $r->count])],
                ['title' => 'Custom Events', 'head' => ['Event', 'Count'], 'rows' => $report['topEvents']->map(fn ($r) => [$r->name, $r->count])],
            ];
        @endphp

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            @foreach ($tables as $table)
                <div class="fade-up bg-white rounded-2xl shadow-soft border border-slate-100 p-6 min-w-0">
                    <h2 class="text-sm font-extrabold text-slate-800 mb-3">{{ $table['title'] }}</h2>
                    @if ($table['rows']->isEmpty())
                        <p class="text-sm text-slate-400">No data for this period.</p>
                    @else
                        <table class="w-full table-fixed text-sm">
                            <thead>
                                <tr class="text-xs uppercase text-slate-400">
                                    @foreach ($table['head'] as $heading)
                                        <th class="py-2 {{ $loop->first ? 'text-left' : 'text-right w-20' }}">{{ $heading }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($table['rows'] as $row)
                                    <tr class="border-t border-slate-100">
                                        @foreach ($row as $cell)
                                            <td class="py-2 {{ $loop->first ? 'truncate pr-3 text-slate-700' : 'text-right font-semibold' }}"
                                                @if ($loop->first) title="{{ $cell }}" @endif>{{ $cell }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if ($report)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const series = @json($series);

        new Chart(document.getElementById('analyticsTraffic'), {
            type: 'line',
            data: {
                labels: series.map((point) => point.label),
                datasets: [
                    { label: 'Page views', data: series.map((point) => point.pageviews), borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.10)', fill: true, tension: .3 },
                    { label: 'Unique visitors', data: series.map((point) => point.visitors), borderColor: '#0ea5e9', backgroundColor: '#0ea5e9', tension: .3 }
                ]
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    });
</script>
@endif
@endpush
