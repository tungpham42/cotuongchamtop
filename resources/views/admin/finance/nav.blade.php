<div class="mb-6 flex gap-2 text-sm font-semibold">
    <a href="{{ route('admin.finance.index') }}" class="px-4 py-2 rounded-xl {{ request()->routeIs('admin.finance.index') ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600' }}">Dòng tiền</a>
    <a href="{{ route('admin.finance.transactions') }}" class="px-4 py-2 rounded-xl {{ request()->routeIs('admin.finance.index') ? 'bg-white border border-slate-200 text-slate-600' : 'bg-indigo-600 text-white' }}">Giao dịch PayOS</a>
</div>
@foreach ($errors->all() as $error)
    <p class="mb-3 text-sm text-rose-600">{{ $error }}</p>
@endforeach
