<?php

return [
    // Receives a copy of every confirmed payout. Falls back to the confirming admin.
    'admin_email' => env('SHAREHOLDER_ADMIN_EMAIL') ?: env('PAYOS_NOTIFY_EMAIL'),

    // NAPAS bank identification numbers (BIN) used inside VietQR.
    'banks' => [
        '970436' => 'Vietcombank',
        '970415' => 'VietinBank',
        '970418' => 'BIDV',
        '970405' => 'Agribank',
        '970407' => 'Techcombank',
        '970422' => 'MB Bank',
        '970416' => 'ACB',
        '970432' => 'VPBank',
        '970423' => 'TPBank',
        '970403' => 'Sacombank',
        '970437' => 'HDBank',
        '970441' => 'VIB',
        '970443' => 'SHB',
        '970431' => 'Eximbank',
        '970426' => 'MSB',
        '970448' => 'OCB',
        '970440' => 'SeABank',
        '970449' => 'LPBank',
        '970429' => 'SCB',
        '970425' => 'ABBANK',
        '970428' => 'Nam A Bank',
        '970409' => 'Bac A Bank',
    ],
];
