<div class="mb-6 flex flex-wrap gap-2 text-sm font-semibold">
    @foreach ([
        ['admin.finance.index', 'Dòng tiền', ['admin.finance.index']],
        ['admin.finance.transactions', 'Giao dịch PayOS', ['admin.finance.transactions', 'admin.finance.show']],
        ['admin.shareholder-payments.index', 'Chi cổ đông', ['admin.shareholder-payments.*']],
    ] as [$tab, $label, $patterns])
        <a href="{{ route($tab) }}" class="px-4 py-2 rounded-xl {{ request()->routeIs(...$patterns) ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600' }}">{{ $label }}</a>
    @endforeach
</div>
@unless (request()->routeIs('admin.shareholder-payments.*'))
    @foreach ($errors->all() as $error)
        <p class="mb-3 text-sm text-rose-600">{{ $error }}</p>
    @endforeach
@endunless
