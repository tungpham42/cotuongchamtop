{{--
    Board + side panel, in the three shapes used by game/play pages.
    Params: $variant ('game' | 'play'), $roomCode, optional $slug
--}}
@php($isPlay = ($variant ?? 'game') === 'play')

@if (!$roomCode && !isset($slug))
    {{-- Free play / setup --}}
    <div class="row">
        <div class="col-lg-6 col-md-12 col-sm-12 col-xs-12 my-1">
            @include('layouts.partials.game.boardSlot')
        </div>
        <div class="col-lg-6 col-md-12 col-sm-12 col-xs-12 mb-auto mt-0 mt-sm-0 mt-md-0 mt-lg-5">
            @yield('rightSide')
        </div>
    </div>
@elseif (!$roomCode && isset($slug))
    {{-- Puzzle --}}
    <div class="puzzle-layout-wrapper">
        <div class="puzzle-layout-board">
            @include('layouts.partials.game.boardSlot')
            @yield('belowBoardExtras')
        </div>
        <div class="puzzle-layout-panel">
            @yield('rightSide')
        </div>
    </div>
@elseif ($isPlay)
    <div id="zg-room" class="zg-room">
        <div class="zg-topbar">
            <a class="zg-tool zg-exit" href="{{ localized_url('room.list') }}" data-toggle="tooltip" data-placement="bottom" title="{{ __('Quay lại sảnh chờ') }}" aria-label="{{ __('Quay lại sảnh chờ') }}"><i class="fad fa-sign-out-alt fa-flip-horizontal"></i></a>
            <div class="zg-tools">
                {{-- Language dropdown: right side with the other tools, inside #zg-room so it also works in fullscreen. --}}
                @include('layouts.partials.game.langDropdown', ['langPlacement' => 'topbar'])
                @include('common.volumeBtn', ['volumeStyle' => ''])
                <button type="button" id="zg-fullscreen" class="zg-tool" data-toggle="tooltip" data-placement="bottom" title="{{ __('Toàn màn hình') }}" aria-label="{{ __('Toàn màn hình') }}"><i class="fad fa-expand-arrows-alt"></i></button>
            </div>
        </div>

        {{-- Turn banner: centred on the page above the table, outside the board area's .zg-topbar-center.
            The JS still finds it by #pvp-turn-banner / #pvp-turn-text / #pvp-conn. --}}
        <div class="zg-turn-center">
            <div id="pvp-turn-banner" class="pvp-turn-banner" role="status" aria-live="polite" data-state="idle">
                <span class="pvp-turn-dot"></span>
                <span id="pvp-turn-text">&nbsp;</span>
                <span id="pvp-conn" class="pvp-conn" data-state="ok" title="{{ __('Đã kết nối') }}"><i class="fas fa-circle"></i></span>
            </div>
        </div>

        {{-- Room (play): Ziga-style table. Seats left/right of the board on desktop, above/below it on mobile.
            Sections come from room_master: zgTopbar, seatMe (viewer / bottom side), seatOpp. --}}
        {{-- Room name / role hint / Cờ úp badge: centred on the page, above the table and outside #zg-room. --}}
        <div class="zg-topbar-center zg-topbar-center--outside">
            @yield('zgTopbar')
        </div>

        <div class="zg-table">
            <div class="zg-slot zg-slot--me">@yield('seatMe')</div>
            <div class="zg-slot zg-slot--board">
                @include('layouts.partials.game.boardSlot')
            </div>
            <div class="zg-slot zg-slot--opp">@yield('seatOpp')</div>
            <div class="zg-slot zg-slot--theme">
                @include('layouts.partials.themeSelector')
            </div>
        </div>

        <div class="zg-chatdock">
            @include('layouts.partials.chat')
        </div>
    </div>
    <script>
        // Fullscreen toggle for the whole table (board + seats + chat).
        (function () {
            var btn = document.getElementById('zg-fullscreen');
            var room = document.getElementById('zg-room');
            if (!btn || !room) return;
            if (!(room.requestFullscreen || room.webkitRequestFullscreen)) { btn.style.display = 'none'; return; }
            function isFull() { return document.fullscreenElement || document.webkitFullscreenElement; }
            btn.addEventListener('click', function () {
                if (isFull()) {
                    (document.exitFullscreen || document.webkitExitFullscreen).call(document);
                } else {
                    (room.requestFullscreen || room.webkitRequestFullscreen).call(room);
                }
            });
            // The board sizes itself from the viewport: let it re-measure when fullscreen changes.
            function refit() { room.classList.toggle('is-fullscreen', !!isFull()); window.dispatchEvent(new Event('resize')); }
            document.addEventListener('fullscreenchange', refit);
            document.addEventListener('webkitfullscreenchange', refit);
        })();
    </script>
@else
    {{-- Room (game) --}}
    <div class="row">
        <div class="col-lg-6 col-md-12 col-sm-12 col-xs-12">
            @include('layouts.partials.game.boardSlot')
        </div>
        <div class="col-lg-6 col-md-12 col-sm-12 col-xs-12 mt-lg-0 mt-md-5 mt-sm-5 mt-xs-5">
            @include('layouts.partials.comments')
            {{-- @include('common.sideAds') --}}
        </div>
    </div>
@endif
