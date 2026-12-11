{{--
    Third-party scripts (analytics, ads, sharing, Google One Tap) are the heaviest work on first load.
    They are injected on the visitor's first interaction, or DELAY_MS after the load event.
    To load one immediately again, move its <script> tag back into common/head.
    Opt-outs (pass to the head include, e.g. from playlayout): $showAds = false drops AdSense,
    $showShareThis = false drops ShareThis.
--}}
<script>
(function () {
    var DELAY_MS = 8000;
    var scripts = [
        { src: 'https://www.googletagmanager.com/gtag/js?id=G-QEW6K9YPY7' },
        { src: 'https://www.googletagmanager.com/gtm.js?id=GTM-WM9GZXN' },
@if ($showAds ?? true)
        { src: 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-3585118770961536', crossOrigin: 'anonymous' },
@endif
@guest
        { src: 'https://accounts.google.com/gsi/client' },
@endguest
@if ($showShareThis ?? true)
        { src: 'https://platform-api.sharethis.com/js/sharethis.js#property=6aeebb26f1368deda47721e4&product=sop' },
@endif
    ];
    var events = ['pointerdown', 'pointermove', 'keydown', 'touchstart', 'wheel', 'scroll'];
    var options = { passive: true, capture: true };
    var done = false;
    var timer = null;

    function load() {
        if (done) { return; }
        done = true;
        clearTimeout(timer);
        events.forEach(function (name) { window.removeEventListener(name, load, options); });
        scripts.forEach(function (attrs) {
            var el = document.createElement('script');
            el.async = true;
            if (attrs.crossOrigin) { el.crossOrigin = attrs.crossOrigin; }
            el.src = attrs.src;
            document.head.appendChild(el);
        });
    }

    events.forEach(function (name) { window.addEventListener(name, load, options); });

    function startTimer() { timer = setTimeout(load, DELAY_MS); }
    if (document.readyState === 'complete') { startTimer(); }
    else { window.addEventListener('load', startTimer); }
})();
</script>
