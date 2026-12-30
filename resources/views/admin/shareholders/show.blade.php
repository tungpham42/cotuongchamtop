@extends('layouts.admin')

@section('title', $shareholder->name)

@section('content')
    <div class="bg-white rounded-2xl shadow-soft border border-slate-100 p-6 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="text-sm text-slate-600">
            <div class="text-2xl font-extrabold text-slate-900">{{ number_format($shareholder->amount, 0, ',', '.') }} ₫</div>
            <div>{{ $shareholder->bank_name }}, {{ $shareholder->bank_account }}</div>
            <div>{{ $shareholder->email }}</div>
            <div>Thanh toán gần nhất: {{ $shareholder->paid_at?->format('d/m/Y H:i') ?? 'chưa có' }}</div>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.shareholders.edit', $shareholder) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-sm font-semibold">Sửa</a>
            <form method="POST" action="{{ route('admin.shareholders.payments.store', $shareholder) }}">
                @csrf
                <button class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold"><i class="fa-solid fa-qrcode mr-1"></i> Thanh toán bằng VietQR</button>
            </form>
        </div>
    </div>
    @include('admin.shareholder-payments.table')
@endsection
