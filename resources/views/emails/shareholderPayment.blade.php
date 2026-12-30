<div style="font-family:Arial,sans-serif;font-size:15px;color:#1e293b">
    <p>{{ $forAdmin ? 'Một khoản chi trả cổ đông vừa được xác nhận.' : 'Kính gửi ' . $payment->shareholder->name . ', khoản thanh toán cho bạn đã được chuyển.' }}</p>
    <table cellpadding="6" style="border-collapse:collapse">
        <tr><td>Mã thanh toán</td><td><b>{{ $payment->transferNote() }}</b></td></tr>
        <tr><td>Cổ đông</td><td>{{ $payment->shareholder->name }}@if ($forAdmin) ({{ $payment->shareholder->email }})@endif</td></tr>
        @if ($payment->percentage !== null)
            <tr><td>Kỳ doanh thu</td><td>{{ $payment->periodLabel() }}</td></tr>
            <tr><td>Tỷ lệ chia</td><td>{{ $payment->percentageLabel() }} doanh thu {{ number_format($payment->revenue_base, 0, ',', '.') }} ₫</td></tr>
            <tr><td>Số giao dịch PayOS</td><td>{{ $payment->incomes()->count() }}</td></tr>
        @endif
        <tr><td>Số tiền</td><td><b>{{ number_format($payment->amount, 0, ',', '.') }} ₫</b></td></tr>
        <tr><td>Ngân hàng</td><td>{{ $payment->bank_name }}</td></tr>
        <tr><td>Số tài khoản</td><td>{{ $forAdmin ? $payment->bank_account : '•••• ' . substr($payment->bank_account, -4) }}</td></tr>
        <tr><td>Ngày thanh toán</td><td>{{ $payment->paid_at->format('d/m/Y H:i') }}</td></tr>
        @if ($payment->transaction_ref)
            <tr><td>Mã giao dịch ngân hàng</td><td>{{ $payment->transaction_ref }}</td></tr>
        @endif
    </table>
</div>
