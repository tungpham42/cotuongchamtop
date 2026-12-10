<?php

use App\Actions\Room\GetRandomRoomAction;
use Illuminate\Support\Facades\Route;

// ==========================================
// CỜ ÚP (揭棋 / Jieqi) — one page per locale
// ==========================================
// Paths come from config('locales.paths.coup.play'). The game itself runs in the
// browser (public/js/coup.js); the view is resources/views/coUp.blade.php.
$coUpTitles = [
    'vi' => 'Cờ úp',
    'en' => 'Jieqi – Hidden Xiangqi',
    'ja' => '揭棋（ジエチー）',
    'ko' => '숨은 장기 (Jieqi)',
    'zh' => '揭棋',
    'de' => 'Jieqi – verdecktes Xiangqi',
    'fr' => 'Jieqi – xiangqi caché',
    'es' => 'Jieqi – xiangqi oculto',
    'ru' => 'Цзеци – скрытая сянци',
    'pt' => 'Jieqi – xiangqi oculto',
];

foreach (config('locales.supported', []) as $locale) {
    $title = $coUpTitles[$locale] ?? $coUpTitles['vi'];

    Route::match(['get', 'post'], localized_path('coup.play', [], $locale), function () use ($locale, $title) {
        return view('coUp', localized_page_data('coup.play', $locale, [
            'headTitle'  => $title,
            'bodyClass'  => 'home coup',
            'randomRoom' => app(GetRandomRoomAction::class)->execute(),
            'roomCode'   => '',
            'cdnUrl'     => url(''),
        ]));
    })->middleware("locale:{$locale}")->name("coup.play.{$locale}");
}
