@extends('layouts.admin')

@section('title', 'Cổ đông')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <form method="GET" class="flex gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Tên, email, số tài khoản"
                   class="w-64 max-w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
            <button class="px-4 py-2.5 rounded-xl bg-slate-200 text-sm font-semibold">Tìm</button>
        </form>
        <a href="{{ route('admin.shareholders.create') }}" class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500">
            <i class="fa-solid fa-plus mr-1"></i> Thêm cổ đông
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-soft border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Cổ đông</th><th class="px-5 py-3">Tài khoản</th>
                        <th class="px-5 py-3 text-right">Số tiền</th><th class="px-5 py-3">Thanh toán gần nhất</th>
                        <th class="px-5 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($shareholders as $shareholder)
                        <tr>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.shareholders.show', $shareholder) }}" class="font-semibold text-indigo-700">{{ $shareholder->name }}</a>
                                <div class="text-xs text-slate-400">{{ $shareholder->email }}</div>
                            </td>
                            <td class="px-5 py-4">{{ $shareholder->bank_name }}<div class="text-xs text-slate-400">{{ $shareholder->bank_account }}</div></td>
                            <td class="px-5 py-4 text-right font-semibold tabular-nums">{{ number_format($shareholder->amount, 0, ',', '.') }} ₫</td>
                            <td class="px-5 py-4">{{ $shareholder->paid_at?->format('d/m/Y H:i') ?? 'Chưa thanh toán' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end items-center gap-3">
                                    <form method="POST" action="{{ route('admin.shareholders.payments.store', $shareholder) }}">
                                        @csrf
                                        <button class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold"><i class="fa-solid fa-qrcode mr-1"></i> Thanh toán</button>
                                    </form>
                                    <a href="{{ route('admin.shareholders.edit', $shareholder) }}" class="text-slate-600">Sửa</a>
                                    <form method="POST" action="{{ route('admin.shareholders.destroy', $shareholder) }}" onsubmit="return confirm('Xóa cổ đông này?');">
                                        @csrf @method('DELETE')
                                        <button class="text-rose-600">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-slate-400">Chưa có cổ đông nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($shareholders->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $shareholders->links() }}</div>
        @endif
    </div>
@endsection
