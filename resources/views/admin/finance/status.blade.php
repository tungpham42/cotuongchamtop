@php
    [$icon, $tone] = [
        'paid' => ['fa-circle-check', 'bg-emerald-50 text-emerald-700'],
        'pending' => ['fa-clock', 'bg-amber-50 text-amber-700'],
        'cancelled' => ['fa-ban', 'bg-slate-100 text-slate-600'],
        'failed' => ['fa-triangle-exclamation', 'bg-rose-50 text-rose-700'],
    ][$status] ?? ['fa-circle-question', 'bg-slate-100 text-slate-600'];
@endphp
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold whitespace-nowrap {{ $tone }}"><i class="fa-solid {{ $icon }}"></i>{{ \App\Http\Controllers\AdminFinanceController::STATUSES[$status] ?? $status }}</span>
