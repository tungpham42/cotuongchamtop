<?php

/*
|--------------------------------------------------------------------------
| Xiangqi theme bundles
|--------------------------------------------------------------------------
| A theme is a bundle: one board image + one piece set, applied together.
| Single source of truth for layouts/partials/themeSelector.blade.php.
|
| board  => public/img/xiangqiboards/{board}.svg
| pieces => public/img/xiangqipieces/{pieces}/{piece}.svg
|
| Display names live in resources/lang/{locale}/themes.php (themes.names.{key}).
| Every board/pieces value used here must also be in the allow-lists of
| App\Http\Requests\ChangeUserInterfaceRequest.
*/

return [
    'default' => 'default',

    'bundles' => [
        'default' => ['board' => 'banco-cozy',   'pieces' => 'cozy'],
        'floral'  => ['board' => 'banco-floral', 'pieces' => 'floral'],
        'golden'  => ['board' => 'banco-gold',   'pieces' => 'golden'],
        'wooden'  => ['board' => 'banco-wood',   'pieces' => 'wooden'],
        'ocean'   => ['board' => 'banco-ocean',  'pieces' => 'ocean'],
        'flame'   => ['board' => 'banco-flame',  'pieces' => 'flame'],
    ],
];
