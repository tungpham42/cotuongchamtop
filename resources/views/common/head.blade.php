<meta charset="utf-8" >
<meta property="og:url" content="{{ url()->full() }}" >
<meta property="fb:app_id" content="279071963296709">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="twitter:card" content="summary">
<meta property="og:type" content="website">
<meta name="theme-color" content="#7a291c" >
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<meta property="og:image" content="@yield('og_image', url('/img/1200x630.jpg'))">
<meta property="og:image:width" content="@yield('og_image_width', '1200')" >
<meta property="og:image:height" content="@yield('og_image_height', '630')" >
<meta property="og:image:alt" content="@yield('og_image_alt', __('Cờ tướng 2 người'))" >
<meta property="og:image:type" content="@yield('og_image_type', 'image/jpeg')" />

{{-- Apply the saved dark/light choice before first paint (no flash). Default is dark. --}}
<script>
(function () {
    var t = 'dark';
    try { var s = localStorage.getItem('xq-theme'); if (s === 'light' || s === 'dark') { t = s; } } catch (e) {}
    document.documentElement.setAttribute('data-theme', t);
    if (t === 'light') {
        var m = document.querySelector('meta[name="theme-color"]');
        if (m) { m.setAttribute('content', '#b4472f'); }
    }
})();
</script>

{{-- First-party analytics (Admin > Analytics). Not loaded on the password reset page: its URL holds the token.
     class_exists keeps the site clean if the code is pulled before `composer install`. --}}
@if (class_exists(\MltStephane\LaravelAnalytics\AnalyticsServiceProvider::class) && config('analytics.enabled') && ! request()->routeIs('password.reset', '*.password.reset'))
    @analytics
@endif

{{-- Board + pieces theme: must stay above the stylesheets and theme-manager.js. --}}
@include('common.themeBoot')

{{-- SEO: Canonical and Hreflang Tags --}}
@isset($canonicalUrl)
<link rel="canonical" href="{{ url($canonicalUrl) }}" >
@endisset

@php
    // One hreflang per supported locale (vi, en, ja, ko, zh, de, fr, es, ru).
    // Priority: full URLs ($alternateUrls) -> paths ($langUrls) -> legacy $langXxUrl vars.
    $hreflangLocales = config('locales.supported', ['vi', 'en', 'ja', 'ko', 'zh', 'de', 'fr', 'es', 'ru']);
    $hreflangDefault = config('locales.default', 'vi');
    $hreflangVars = get_defined_vars();
    $hreflangUrls = [];
    foreach ($hreflangLocales as $hreflangCode) {
        $legacyKey = 'lang' . ucfirst($hreflangCode) . 'Url';
        if (!empty($alternateUrls[$hreflangCode])) {
            $hreflangUrls[$hreflangCode] = $alternateUrls[$hreflangCode];
        } elseif (!empty($langUrls[$hreflangCode])) {
            $hreflangUrls[$hreflangCode] = url($langUrls[$hreflangCode]);
        } elseif (!empty($hreflangVars[$legacyKey])) {
            $hreflangUrls[$hreflangCode] = url($hreflangVars[$legacyKey]);
        }
    }
@endphp
@foreach($hreflangUrls as $hreflangCode => $hreflangHref)
<link rel="alternate" hreflang="{{ $hreflangCode }}" href="{{ $hreflangHref }}" />
@endforeach
@if(!empty($hreflangUrls))
<link rel="alternate" hreflang="x-default" href="{{ $hreflangUrls[$hreflangDefault] ?? reset($hreflangUrls) }}" />
@endif

<link rel="apple-touch-icon" href="{{ asset('img/app-icons/apple-touch-icon-iphone-game.png') }}">
<link rel="apple-touch-icon" sizes="76x76" href="{{ asset('img/app-icons/apple-touch-icon-ipad-game.png') }}">
<link rel="apple-touch-icon" sizes="120x120" href="{{ asset('img/app-icons/apple-touch-icon-iphone-retina-game.png') }}">
<link rel="apple-touch-icon" sizes="152x152" href="{{ asset('img/app-icons/apple-touch-icon-ipad-retina-game.png') }}">
<link rel="icon" sizes="32x32" href="{{ asset('img/favicon-32x32-game.png') }}" >
<link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
{{-- Bootswatch Yeti is not render-blocking: a small inline subset (common/bootstrapCritical) covers the
     first paint and the full file swaps in when it has loaded. It also pulls in the Open Sans @import,
     which used to block rendering as well. It must stay above common/criticalCSS in the cascade. --}}
@include('common.bootstrapCritical')
<link media="print" onload="this.media='all'" rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootswatch/4.6.2/yeti/bootstrap.min.css" integrity="sha512-o9NK3edLgKJjQxISJIJFMI2w1yPCyBVK0OffzNAN7j3BNt6am8T5VIq9ZblOFKdhkJhvyLWnOWslPSj1uS4MjQ==" crossorigin="anonymous" referrerpolicy="no-referrer" >
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootswatch/4.6.2/yeti/bootstrap.min.css" integrity="sha512-o9NK3edLgKJjQxISJIJFMI2w1yPCyBVK0OffzNAN7j3BNt6am8T5VIq9ZblOFKdhkJhvyLWnOWslPSj1uS4MjQ==" crossorigin="anonymous" referrerpolicy="no-referrer" ></noscript>
<link media="print" onload="this.media='all'" rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/css/dataTables.bootstrap4.min.css" integrity="sha512-PT0RvABaDhDQugEbpNMwgYBCnGCiTZMh9yOzUsJHDgl/dMhD9yjHAwoumnUk3JydV3QTcIkNDuN40CJxik5+WQ==" crossorigin="anonymous" referrerpolicy="no-referrer" >
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/css/dataTables.bootstrap4.min.css" integrity="sha512-PT0RvABaDhDQugEbpNMwgYBCnGCiTZMh9yOzUsJHDgl/dMhD9yjHAwoumnUk3JydV3QTcIkNDuN40CJxik5+WQ==" crossorigin="anonymous" referrerpolicy="no-referrer" ></noscript>
<link media="print" onload="this.media='all'" rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flag-icons/7.1.0/css/flag-icons.min.css" integrity="sha512-bZBu2H0+FGFz/stDN/L0k8J0G8qVsAL0ht1qg5kTwtAheiXwiRKyCq1frwfbSFSJN3jooR5kauE0YjtPzhZtJQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flag-icons/7.1.0/css/flag-icons.min.css" integrity="sha512-bZBu2H0+FGFz/stDN/L0k8J0G8qVsAL0ht1qg5kTwtAheiXwiRKyCq1frwfbSFSJN3jooR5kauE0YjtPzhZtJQ==" crossorigin="anonymous" referrerpolicy="no-referrer" /></noscript>
<link media="print" onload="this.media='all'" rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intro.js/2.9.3/introjs.min.css" integrity="sha512-DcHJLWkmfnv+isBrT8M3PhKEhsHWhEgulhr8m5EuGhdAG9w+vUyjlwgR4ISLN0+s/m4ItmPsTOqPzW714dtr5w==" crossorigin="anonymous" referrerpolicy="no-referrer">
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intro.js/2.9.3/introjs.min.css" integrity="sha512-DcHJLWkmfnv+isBrT8M3PhKEhsHWhEgulhr8m5EuGhdAG9w+vUyjlwgR4ISLN0+s/m4ItmPsTOqPzW714dtr5w==" crossorigin="anonymous" referrerpolicy="no-referrer"></noscript>
{{-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/pace/1.2.4/themes/red/pace-theme-loading-bar.min.css" integrity="sha512-L7L86P7/Kgjmnc8/oz6wEpwzWXf2ezUPLgOt+bAdquy7SA0kK8ZtAFrTQpJN0mdtkILJ71UsRTL8sZGRS9bs1g==" crossorigin="anonymous" referrerpolicy="no-referrer" /> --}}
<link media="print" onload="this.media='all'" rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.bootstrap4.min.css">
<noscript><link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.bootstrap4.min.css"></noscript>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link media="print" onload="this.media='all'" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..900;1,9..144,400..900&family=Lexend+Deca:wght@100..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&family=Roboto:ital,wght@0,100..900;1,100..900&family=Texturina:ital,opsz,wght@0,12..72,100..900;1,12..72,100..900&display=swap" rel="stylesheet">
<noscript><link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..900;1,9..144,400..900&family=Lexend+Deca:wght@100..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&family=Roboto:ital,wght@0,100..900;1,100..900&family=Texturina:ital,opsz,wght@0,12..72,100..900;1,12..72,100..900&display=swap" rel="stylesheet"></noscript>

{{-- Critical CSS: shared above-the-fold layout and navigation. --}}
@include('common.criticalCSS')
{{-- Non-critical CSS: preload it without blocking the first paint. --}}
<link rel="preload" as="style" href="{{ asset('css/fa/css/all.deferred.css?v=1') }}" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="{{ asset('css/fa/css/all.deferred.css?v=1') }}"></noscript>
<link rel="preload" as="style" href="{{ asset('css/remaining.deferred.css?v=1') }}" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="{{ asset('css/remaining.deferred.css?v=1') }}"></noscript>
<style>
  #st-3, #st-3 * {
    z-index: 0 !important;
  }
</style>
@if (!($showAds ?? true))
<style>
  .adsense,
  .adsbygoogle,
  #ads,
  .aff-link,
  .hoc-link {
    display: none !important;
  }
</style>
@endif
<link rel="manifest" href="{{ asset('manifest.webmanifest?v=3') }}">
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}

// Google Consent Mode v2. Visitors in the EEA, UK and Switzerland start with
// storage denied until they accept the cookie banner; everyone else keeps the
// previous behaviour (granted). A stored choice (cookie value 1 = accepted,
// 0 = rejected) always wins, on every page load. The region default must be
// declared before the global one.
(function () {
    var granted = { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted', analytics_storage: 'granted' };
    var denied = { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' };
    var regulated = ['AT','BE','BG','HR','CY','CZ','DK','EE','FI','FR','DE','GR','HU','IS','IE','IT','LV','LI','LT','LU','MT','NL','NO','PL','PT','RO','SK','SI','ES','SE','GB','CH'];

    gtag('consent', 'default', Object.assign({ region: regulated }, denied));
    gtag('consent', 'default', granted);

    var choice = document.cookie.match(/(?:^|; ){{ config('cookie-consent.cookie_name') }}=([01])(?:;|$)/);
    if (choice) {
        gtag('consent', 'update', choice[1] === '1' ? granted : denied);
    }
})();

gtag('js', new Date());

gtag('config', 'G-QEW6K9YPY7');
</script>
<script>window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});</script>
@include('common.schemaOrg')
<script type="text/javascript" src="{{ asset('js/theme-manager.js?v=7') }}"></script>

@guest
<div id="g_id_onload"
     data-client_id="{{ config('services.google.client_id') }}"
     data-login_uri="{{ route('login.google.onetap') }}"
     data-auto_prompt="true"
     data-position="top_right">
</div>
@endguest
{{-- jQuery is no longer loaded here (it blocked rendering): see common/scripts, which loads it right before the scripts that need it. --}}
@include('common.deferredThirdParty')
