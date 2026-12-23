<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enforce "default-src 'self'"
    |--------------------------------------------------------------------------
    |
    | The views still rely on inline scripts/styles and third-party hosts
    | (cdnjs, jsDelivr, Google Fonts, Analytics...), which this directive
    | blocks. While false it is sent as Report-Only: browsers log violations
    | in the console but load everything as before.
    |
    */

    'csp_enforce_default_src' => env('CSP_ENFORCE_DEFAULT_SRC', false),

];
