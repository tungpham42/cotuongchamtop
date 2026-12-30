@extends('layouts.admin')

@section('title', 'Thanh toán cổ đông')

@section('content')
    <form method="POST" action="{{ route('admin.shareholder-payments.store') }}" class="mb-6 bg-white rounded-2xl shadow-soft border border-slate-100 p-5 flex flex-col md:flex-row md:items-end gap-4">
        @csrf
        <label class="block flex-1 text-sm font-semibold">Cổ đông
            <select name="shareholder_id" required class="mt-1 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                <option value="">Chọn cổ đông</option>
                @foreach ($shareholders as $shareholder)
                    <option value="{{ $shareholder->id }}" @selected($selected === $shareholder->id)>{{ $shareholder->name }} ({{ $shareholder->bank_name }}, {{ $shareholder->bank_account }})</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-semibold">Số tiền (VND)
            <input type="number" name="amount" min="1000" step="1" value="{{ old('amount') }}" required class="mt-1 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
        </label>
        <button class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold"><i class="fa-solid fa-qrcode mr-1"></i> Tạo mã VietQR</button>
    </form>
    @foreach ($errors->all() as $error)
        <p class="mb-3 text-sm text-rose-600">{{ $error }}</p>
    @endforeach

    <p class="mb-4 text-sm text-slate-500">Tổng đã chi trả: <b class="text-slate-900">{{ number_format($totalPaid, 0, ',', '.') }} ₫</b></p>
    @include('admin.shareholder-payments.table')
@endsection
