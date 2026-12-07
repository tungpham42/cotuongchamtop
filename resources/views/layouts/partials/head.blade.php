<meta charset="utf-8" >
<title>{{ url()->current() == localized_url('ai.home') ? __('Cờ Tướng Online Miễn Phí – Chơi Cờ Tướng 2 Người, Với Máy & Cờ Thế') : __(':title - Cờ Tướng Online Miễn Phí – Chơi Cờ Tướng 2 Người, Với Máy & Cờ Thế', ['title' => $headTitle]) }}</title>
<meta name="keywords" content="{{ __('meta_keywords') }}" >
<meta property="article:tag" content="{{ __('cờ tướng') }}">
<meta name="description" content="{{ __('meta_desc') }}" >
<meta property="og:title" content="{{ url()->current() == localized_url('ai.home') ? __('Cờ Tướng Online Miễn Phí – Chơi Cờ Tướng 2 Người, Với Máy & Cờ Thế') : __(':title - Cờ Tướng Online Miễn Phí – Chơi Cờ Tướng 2 Người, Với Máy & Cờ Thế', ['title' => $headTitle]) }}" >
<meta property="og:description" content="{{ __('meta_desc') }}" >
@include('common.head')
@if ($preloadJquery ?? true)
{{-- jQuery is executed from the body (common/scripts); start downloading it now, off the render path. --}}
<link rel="preload" as="script" href="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer">
@endif

<style>
    /* The board itself stays still; piece effects live in boardClickInteraction. */
    #ban-co, #ban-co:hover, #ban-co:active, #ban-co:focus-within {
        transform: none !important;
        scale: none !important;
        transition: none !important;
    }
    #ban-co .highlight1-e13fc,
    #ban-co .highlight2-e0a03 { box-shadow: none !important; background: transparent !important; }
</style>

@include('layouts.partials.capturedPieces')
@include('layouts.partials.boardClickInteraction')
