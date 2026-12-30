@extends('layouts.admin')

@section('title', $shareholder->name)

@section('content')
    <div class="bg-white rounded-2xl shadow-soft border border-slate-100 p-6 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="text-sm text-slate-600">
            <div>{{ $shareholder->bank_name }}, {{ $shareholder->bank_account }}</div>
            <div>{{ $shareholder->email }}</div>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.shareholders.edit', $shareholder) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-sm font-semibold">Sửa</a>
            <a href="{{ route('admin.shareholder-payments.index', ['shareholder' => $shareholder->id]) }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Tạo khoản chi ở mục Payouts</a>
        </div>
    </div>
    @include('admin.shareholder-payments.table')
@endsection
