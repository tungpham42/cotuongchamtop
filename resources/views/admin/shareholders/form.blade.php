@extends('layouts.admin')

@section('title', $shareholder->exists ? 'Sửa cổ đông' : 'Thêm cổ đông')

@php($input = 'mt-1 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm')

@section('content')
    <form method="POST" class="max-w-xl bg-white rounded-2xl shadow-soft border border-slate-100 p-6 space-y-4"
          action="{{ $shareholder->exists ? route('admin.shareholders.update', $shareholder) : route('admin.shareholders.store') }}">
        @csrf
        @if ($shareholder->exists) @method('PUT') @endif

        @if ($errors->any())
            <ul class="rounded-xl bg-rose-50 text-rose-700 text-sm p-4">
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        @endif

        <label class="block text-sm font-semibold">Họ tên
            <input name="name" value="{{ old('name', $shareholder->name) }}" required class="{{ $input }}">
        </label>
        <label class="block text-sm font-semibold">Ngân hàng
            <select name="bank_bin" required class="{{ $input }}">
                <option value="">Chọn ngân hàng</option>
                @foreach (config('shareholders.banks') as $bin => $bank)
                    <option value="{{ $bin }}" @selected((string) old('bank_bin', $shareholder->bank_bin) === (string) $bin)>{{ $bank }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-semibold">Số tài khoản
            <input name="bank_account" value="{{ old('bank_account', $shareholder->bank_account) }}" required class="{{ $input }}">
        </label>
        <label class="block text-sm font-semibold">Email
            <input type="email" name="email" value="{{ old('email', $shareholder->email) }}" required class="{{ $input }}">
        </label>
        <label class="block text-sm font-semibold">Số tiền (VND)
            <input type="number" name="amount" min="1000" step="1" value="{{ old('amount', $shareholder->amount) }}" required class="{{ $input }}">
        </label>
        <label class="block text-sm font-semibold">Ngày thanh toán gần nhất (tự cập nhật khi xác nhận)
            <input type="datetime-local" name="paid_at" value="{{ old('paid_at', $shareholder->paid_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
        </label>

        <div class="flex gap-3">
            <button class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold">Lưu cổ đông</button>
            <a href="{{ route('admin.shareholders.index') }}" class="px-5 py-2.5 text-sm text-slate-500">Quay lại</a>
        </div>
    </form>
@endsection
