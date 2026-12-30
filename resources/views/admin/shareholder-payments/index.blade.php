@extends('layouts.admin')

@section('title', 'Thanh toán cổ đông')

@section('content')
    <p class="mb-4 text-sm text-slate-500">Tổng đã chi trả: <b class="text-slate-900">{{ number_format($totalPaid, 0, ',', '.') }} ₫</b></p>
    @include('admin.shareholder-payments.table')
@endsection
