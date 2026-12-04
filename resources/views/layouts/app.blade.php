@php
    // Body class: explicit $bodyClass wins, otherwise derive it from the route name
    // (wildcards cover every locale prefix).
    $bodyClassToApply = $bodyClass ?? '';

    if (!$bodyClassToApply) {
        if (request()->routeIs('login', '*.login', 'register', '*.register', 'password.*', '*.password.*')) {
            $bodyClassToApply = 'login';
        } elseif (request()->routeIs('app.dashboard', '*.app.dashboard', 'app.ranking', '*.app.ranking', 'app.history', '*.app.history', 'room.list', '*.room.list', 'puzzle.list', '*.puzzle.list', 'search', '*.search')) {
            $bodyClassToApply = 'dashboard';
        }
    }
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.app.head')
    {{-- Arena redesign layer: must load after full.css / theme-cozy (see AGENTS.md: assets are plain CSS, no build step). --}}
    <link rel="stylesheet" href="{{ asset('css/arena-redesign.css?v=2') }}">
</head>
<body class="{{ trim($bodyClassToApply . ' xq-arena') }}" data-layout="app">
    @include('common.afterBody')
    <div class="xq-progress" aria-hidden="true"></div>

    <div id="app">
        @include('common.adsenseTop')
        @include('layouts.partials.header')
        <input type="hidden" name="piecesUrl" id="piecesUrl" value="{{ url('/') }}">
        @include('common.themes')

        {{-- No bg-dark here: the xiangqi artwork on <body> must show through. --}}
        <main class="py-5">
            <script>
                // Global AJAX loading state
                $(document).on({
                    ajaxStart: () => $('body').addClass('waiting'),
                    ajaxComplete: () => $('body').removeClass('waiting')
                });
            </script>
            @yield('content')
        </main>

        @include('layouts.partials.app.footer')
    </div>

    @include('common.contactBtn')
    @include('common.onlineCounter')
    @include('layouts.partials.karmaToast')

    <script>
        // Reading-progress bar (purely decorative; passive listener, one rAF per frame).
        (function () {
            var bar = document.querySelector('.xq-progress');
            if (!bar) return;
            var ticking = false;
            function update() {
                var h = document.documentElement;
                var max = h.scrollHeight - h.clientHeight;
                bar.style.setProperty('--xq-progress', max > 0 ? Math.min(1, h.scrollTop / max) : 0);
                ticking = false;
            }
            window.addEventListener('scroll', function () {
                if (!ticking) { ticking = true; requestAnimationFrame(update); }
            }, { passive: true });
            window.addEventListener('resize', update);
            update();
        })();
    </script>
</body>
</html>
