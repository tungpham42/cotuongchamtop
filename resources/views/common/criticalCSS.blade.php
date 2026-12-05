@php
    // Inline critical CSS, cached per file version so the file is read once, not per request.
    $__criticalPath = public_path('css/critical.min.css');
    $__critical = is_file($__criticalPath)
        ? \Illuminate\Support\Facades\Cache::rememberForever('critical-css:' . filemtime($__criticalPath), fn () => file_get_contents($__criticalPath))
        : '';
@endphp
@if($__critical !== '')
<style id="critical-css">{!! $__critical !!}</style>
@endif
