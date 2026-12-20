@extends('layouts.playlayout')

@php
    // Rematch is offered to both seats (Host/Red and Guest/Black) of every normal (non-tournament)
    // match, however the players got into the room:
    //  - matchmaking (Find match): seats are pre-filled with user ids or match session ids
    //  - invite link: the invited player is NOT in the room row yet when the page renders, and either
    //    player may be anonymous. Seats are identified when the rematch is requested/accepted
    //    (user id if logged in, otherwise the browser match session id; see RoomController::rematch()).
    //
    // So this must not depend on who is stored in the room row at render time. Whether a rematch is
    // really possible is validated by the server.
    $uid = auth()->id();
    $isGuestSeat = in_array($role, ['guest', 'black'], true);
    // A logged-in invited guest is written into rooms.guest_id only after the page rendered.
    $isInvitedGuestSeat = $isGuestSeat
        && auth()->check()
        && !empty($room->host_id)
        && empty($room->guest_id)
        && $uid != $room->host_id;
    $isRegisteredPlayer = $role !== 'random'
        && auth()->check()
        && ($uid == $room->host_id || $uid == $room->guest_id || $isInvitedGuestSeat);
    $canRematch = in_array($role, ['host', 'guest', 'red', 'black'], true)
        && !isset($room->tournament_id);
    // Cờ úp: only the public position goes to the browser, never the shuffle.
    $isHidden = (bool) $room->is_hidden_pieces;
    $hiddenState = $isHidden
        ? $room->hiddenGame()->state() + ['resigned' => $room->resignedSide()]
        : null;

    // Cờ úp: put the variant name in front of the page title, e.g. "Cờ úp - Chủ phòng - Phòng: X"
    // (en: "Jieqi (hidden xiangqi) - Host - Room: X"). The label comes from lang/coup/{locale}.json.
    // $headTitle is reassigned here because @extends renders the layout with this view's variables,
    // so layouts.partials.head uses the prefixed title for both <title> and og:title.
    if ($isHidden && !empty($headTitle)) {
        $coupLabel = __('Cờ úp');
        if (!str_starts_with((string) $headTitle, $coupLabel)) {
            $headTitle = $coupLabel . ' - ' . $headTitle;
        }
    }
@endphp

@if($isHidden)
    @section('og_image', asset('img/co-up.jpg'))
@endif

{{-- ==========================================================================
     ZIGA-STYLE TABLE (see public/css/room-ziga.css, markup in game/boardArea.blade.php)
       zgTopbar : turn banner (+ role hint while nobody has joined yet)
       seatMe   : the bottom side of the board (the viewer's own seat, with the resign button)
       seatOpp  : the other side
     ========================================================================== --}}
@php
    // Same rule the board config uses further down: spectators see the side to move at the bottom.
    $bottomSide = $role === 'watch'
        ? (str_contains((string) $room->fen, ' r ') ? 'red' : 'black')
        : ($orientation === 'black' ? 'black' : 'red');
    $topSide = $bottomSide === 'red' ? 'black' : 'red';
    $seatUserIds = ['red' => $room->host_id, 'black' => $room->guest_id];
    $isPlayer = $role !== 'watch';
    // "Waiting for the opponent": a real room (host or guest seat) whose other seat is still empty.
    // Anonymous matchmaking seats (red/black) have no user ids at all, so an empty id there proves
    // nothing: only user-based rooms (host/guest) can tell that the opponent has not joined yet.
    $oppWaiting = in_array($role, ['host', 'guest'], true) && empty($seatUserIds[$topSide]);
    // A game begins, and its clocks start, only once two players are in the room (Room::bothSeatsFilled).
    // Players keep their seat with a heartbeat (see "Two players needed" below); spectators sit nowhere.
    $mySide = $isPlayer ? ($orientation === 'black' ? 'black' : 'red') : null;
    $seatsReady = !is_null($room->result) || $room->hasStarted() || $room->bothSeatsFilled();
    $resignSteps = ['host' => '4', 'red' => '5', 'guest' => '2', 'black' => '2', 'random' => '1'];
    $resignStep = $resignSteps[$role] ?? '1';

    // Arena language dropdown (layouts.partials.game.langDropdown, included by playlayout): this same room
    // page in every supported language. The room code never changes, only the path segments do
    // (room/{code}/red -> phong/{code}/do ...). Cờ úp rooms resolve to their "{page}.hidden" route key.
    $roomPageKey = room_page_key('room.' . $role, $room);
    $roomPaths = config('locales.paths', []);
    $arenaLangUrls = [];
    foreach (config('locales.supported', []) as $langCode) {
        $arenaLangUrls[$langCode] = isset($roomPaths[$roomPageKey])
            ? localized_path($roomPageKey, ['code' => $roomCode], $langCode)
            : localized_path('home', [], $langCode);
    }
@endphp

@section('zgTopbar')
    @if (!isset($room->host_id))
        @php
            $titleMap = [
                'host' => 'Bạn là chủ phòng',
                'guest' => 'Bạn đã được mời',
                'red' => 'Bạn là quân Đỏ',
                'black' => 'Bạn là quân Đen',
            ];
        @endphp
        @if ($role === 'watch')
            <span class="zg-role" data-toggle="tooltip" data-placement="bottom" title="{{ __('Quan sát hai kỳ thủ đang chơi') }}">{{ __('Bạn đang theo dõi') }}</span>
        @elseif ($role === 'random')
            <span class="zg-role" data-toggle="tooltip" data-placement="bottom" title="{{ __('Bạn đang đi quân đen') }}">{{ __('Bạn đang đánh ngẫu nhiên') }}</span>
        @else
            <span class="zg-role" data-toggle="tooltip" data-placement="bottom" title="{{ __($orientation === 'red' ? 'Bạn đang đi quân đỏ' : 'Bạn đang đi quân đen') }}">{{ __($titleMap[$role]) }}</span>
        @endif
    @endif
    {{-- Turn banner (replaces the room name). The JS drives it by #pvp-turn-banner / #pvp-turn-text / #pvp-conn. --}}
    <div id="pvp-turn-banner" class="pvp-turn-banner" role="status" aria-live="polite" data-state="idle">
        <span class="pvp-turn-dot"></span>
        <span id="pvp-turn-text">&nbsp;</span>
        <span id="pvp-conn" class="pvp-conn" data-state="ok" title="{{ __('Đã kết nối') }}"><i class="fas fa-circle"></i></span>
    </div>
    @if ($isHidden)
        @include('layouts.partials.coup.coupBadge')
    @endif
@endsection

@section('seatMe')
    @include('layouts.partials.room.seat', [
        'seatSide' => $bottomSide,
        'seatUserId' => $seatUserIds[$bottomSide],
        'seatMe' => $isPlayer,
        'seatWaiting' => false,
        'seatResignStep' => $isPlayer ? $resignStep : null,
    ])
@endsection

@section('seatOpp')
    @include('layouts.partials.room.seat', [
        'seatSide' => $topSide,
        'seatUserId' => $seatUserIds[$topSide],
        'seatMe' => false,
        'seatWaiting' => $oppWaiting,
    ])
@endsection

@section('boardOverlay')
@if ($isPlayer)
    <div id="zg-start-gate" class="text-center {{ $seatsReady ? 'd-none' : '' }}" role="status" aria-live="polite">
        <p class="text-light lead mb-1"><i class="fas fa-circle-notch fa-spin"></i> {{ __('Đang chờ đối thủ vào phòng...') }}</p>
        <p class="text-light small mb-0">{{ __('Ván đấu và đồng hồ chỉ bắt đầu khi đủ 2 người chơi.') }}</p>
    </div>
@endif
@endsection

@section('aboveBoard')
<link rel="stylesheet" href="{{ asset('css/room-ziga.css?v=14') }}">
<link rel="stylesheet" href="{{ asset('css/ziga-timer.css?v=3') }}">
<script src="{{ asset('js/ziga-timer.js?v=4') }}"></script>

@if ($isPlayer)
    {{-- Shown until both players are in the room: no move can be made and no clock runs before that.
         The markup lives in the `boardOverlay` section below, so it renders inside #xq-stage on top of the board. --}}
    <style>
        #zg-start-gate {
            position: absolute;
            top: 50%; /* refined by the script below so it tracks the board, not the clocks around it */
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 30;
            width: max-content;
            max-width: calc(100% - 24px);
            margin: 0;
            padding: .6rem .9rem;
            border-radius: 4px;
            border: 1px solid var(--xq-accent);
            background: rgba(var(--xq-surface-rgb), .92);
            -webkit-backdrop-filter: var(--glass-blur, blur(8px));
            backdrop-filter: var(--glass-blur, blur(8px));
            box-shadow: 0 6px 22px rgba(var(--xq-shadow-rgb), .55), 0 0 18px rgba(var(--xq-glow-rgb), .3);
            pointer-events: none;
        }
        #zg-start-gate .lead { font-size: 1.05rem; }
        #zg-start-gate.d-none { display: none !important; }
    </style>
    <script>
        // Keep the gate on the vertical centre of the board itself (#ban-co). The stage also holds the clock
        // plaques and captured trays, so its own centre is not always the board's centre.
        (function () {
            function centerStartGate() {
                var gate = document.getElementById('zg-start-gate');
                var board = document.getElementById('ban-co');
                if (!gate || !board || !board.offsetHeight) return;
                gate.style.top = (board.offsetTop + board.offsetHeight / 2) + 'px';
            }
            function init() {
                var board = document.getElementById('ban-co');
                centerStartGate();
                window.addEventListener('resize', centerStartGate);
                window.addEventListener('load', centerStartGate);
                if (board && window.ResizeObserver) new ResizeObserver(centerStartGate).observe(board);
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }
        })();
    </script>
@endif

@if ($canRematch)
    {{-- Shown when the game is over. Sits right under the .zg-topbar-center header row so it is the first thing seen. --}}
    <style>
        #rematch-panel {
            max-width: 560px;
            margin: .75rem auto;
            padding: 0.5rem !important;
            border-radius: 4px !important;
            border: 1px solid var(--xq-accent);
            background: rgba(var(--xq-surface-rgb), .92);
            -webkit-backdrop-filter: var(--glass-blur, blur(8px));
            backdrop-filter: var(--glass-blur, blur(8px));
            box-shadow: 0 6px 22px rgba(var(--xq-shadow-rgb), .55), 0 0 18px rgba(var(--xq-glow-rgb), .3);
            animation: rematchPanelIn .35s cubic-bezier(.175, .885, .32, 1.275) both;
        }
        #rematch-panel .btn { min-width: 9rem; border-radius: 4px !important; }
        @keyframes rematchPanelIn {
            from { opacity: 0; transform: translateY(-8px) scale(.97); }
            to   { opacity: 1; transform: none; }
        }
        @media (prefers-reduced-motion: reduce) { #rematch-panel { animation: none; } }
    </style>
    <div id="rematch-panel" class="text-center d-none" role="status" aria-live="polite"></div>
    <script>
        // Re-position the rematch panel directly below the .zg-topbar-center header row (it is rendered in
        // the aboveBoard section, so it is moved once the whole layout exists). The element keeps its id,
        // so all the rematch logic that targets #rematch-panel keeps working. If the row is missing,
        // the panel simply stays where it was rendered.
        (function () {
            function placeRematchPanel() {
                var panel = document.getElementById('rematch-panel');
                var header = document.querySelector('.zg-topbar-center');
                if (!panel || !header || header.nextElementSibling === panel) return;
                header.parentNode.insertBefore(panel, header.nextSibling);
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', placeRematchPanel);
            } else {
                placeRematchPanel();
            }
        })();
    </script>
@endif
@endsection

@section('aboveContent')
@if ($role !== 'watch')
    <!-- INCLUDE VIDEO CALL COMPONENT HERE -->
    @if(isset($room->host_id) && in_array($role, ['host', 'guest', 'red', 'black']) && auth()->check())
        <div class="w-100 mx-auto">
            @include('layouts.partials.videoCall')
        </div>
    @endif
    <!-- END VIDEO CALL COMPONENT -->
@endif
@include('layouts.partials.inviteLink')
@endsection

@section('belowContent')
    @if ($role === 'watch')
        @if (!isset($room->host_id) && !isset($room->result))
            <p class="w-100 text-center">
                @if (str_contains($room->fen, ' r '))
                    <a data-step="2" data-intro="{{ __('Ấn vào đây để vào ván đấu khi đến lượt bạn') }}" id="join-link" class="btn btn-danger text-light btn-lg showPromotion" href="{{ room_url('room.host', $room) }}" data-toggle="tooltip" data-placement="top" title="{{ __('Đến lược bạn đi') }}"><i class="fad fa-sign-in-alt"></i> {{ __('Vào trận') }}</a>
                @elseif (str_contains($room->fen, ' b '))
                    <a data-step="2" data-intro="{{ __('Ấn vào đây để vào ván đấu khi đến lượt bạn') }}" id="join-link" class="btn btn-dark text-light btn-lg showPromotion" href="{{ room_url('room.guest', $room) }}" data-toggle="tooltip" data-placement="top" title="{{ __('Đến lược bạn đi') }}"><i class="fad fa-sign-in-alt"></i> {{ __('Vào trận') }}</a>
                @endif
            </p>
        @elseif (isset($room->result))
            <p class="w-100 text-center">
                <span class="text-light lead">{{ __('Đã đấu xong') }}</span>
            </p>
        @endif
    @endif

    @include('layouts.partials.kypho')

    @if ($isHidden)
        <style>
            #ban-co img.coup-hidden {
                filter: var(--xq-piece-filter, drop-shadow(0 2px 2px rgba(60, 34, 8, .35)))
                        drop-shadow(0 0 6px rgba(var(--xq-fx-glow-rgb, 255, 178, 70), .8));
            }
            #ban-co img.coup-flip { animation: coupFlip .7s cubic-bezier(.2, .9, .3, 1.15) both; }
            @keyframes coupFlip {
                0%   { rotate: y 90deg; scale: 1.3; }
                55%  { rotate: y 0deg;  scale: 1.18; }
                100% { rotate: y 0deg;  scale: 1; }
            }
            @media (prefers-reduced-motion: reduce) { #ban-co img.coup-flip { animation: none; } }
        </style>
        <script src="{{ asset('js/coup.js?v=4') }}"></script>
        <script src="{{ asset('js/coup-room.js?v=1') }}"></script>
    @endif

    <script>
        @if ($role === 'host' && $room['pass'] != null)
        function validateForm() {
            document.getElementById('status').innerHTML = "{{ __('Đang xử lý') }}...";

            let formData = {
                'ma-phong': '{{ $roomCode }}',
                'pass': $('#inputPassword').val(),
                'lang': '{{ app()->getLocale() }}' // <-- Tell the API which language to use
            };

            $.ajax({
                url: "{{ url('/api/changePass') }}",
                type: "POST",
                data : formData,
                dataType: 'json',
                success: function(data) {
                    $('#status').text(data.message);
                    if (data.code) $('#inputPassword').val("");
                },
                error: function (jqXHR) { $('#status').text(jqXHR); }
            });
        }
        @endif

        @if ($role !== 'watch' && $room['pass'] != null)
        $(document).ready(function() {
            bootbox.prompt({
                title: "{{ __('Nhập mật khẩu để vào phòng') }}:",
                centerVertical: true,
                closeButton: false,
                locale: '{{ __('vi') }}',
                buttons: {
                    confirm: { label: '<i class="fas fa-check"></i> {{ __('Nhập') }}', className: 'btn-danger pulse-red' },
                    cancel: { className: 'btn-dark text-light' }
                },
                callback: function(password){
                    if (password != null) {
                        $.ajax({
                            type: "GET",
                            url: '{{ url('/api') }}/getPass/{{ $roomCode }}',
                            dataType: 'text'
                        }).done(function(data) {
                            if (data != password) {
                                bootbox.alert({
                                    message: "{{ __('Sai mật khẩu! Bạn sẽ được chuyển hướng về Trang chủ') }}",
                                    size: 'small',
                                    centerVertical: true,
                                    closeButton: false,
                                    locale: '{{ __('vi') }}',
                                    buttons: { ok: { className: 'btn-danger pulse-red' } },
                                    callback: function () { window.location.href = '{{ localized_url('ai.home') }}'; }
                                });
                            }
                        });
                    } else {
                        bootbox.alert({
                            message: "{{ __('Bạn đã ấn Hủy! Bạn sẽ được chuyển hướng về Trang chủ') }}",
                            size: 'small',
                            centerVertical: true,
                            closeButton: false,
                            locale: '{{ __('vi') }}',
                            buttons: { ok: { className: 'btn-danger pulse-red' } },
                            callback: function () { window.location.href = '{{ localized_url('ai.home') }}'; }
                        });
                    }
                }
            });
        });
        @endif

        let board = null;
        @if ($isHidden)
        let game = CoUpRoom.createGame(@json($hiddenState));
        const coupGame = game;
        let coupShownPly = game.ply();
        let coupMask = null;
        @else
        let game = new Xiangqi();
        const coupGame = null;
        @endif
        let currentFEN = '';
        let alertShown = false;
        let timeUp = false; // the Ziga clock ran out: the game is over, nobody may move
        let hasGameOverSound = false;
        let resignAlertShown = false;
        let kypho = null;
        let lastMoveIccs = null;
        let expectedFEN = null;

        @if ($role === 'watch')
            let serverFen = '{!! $room->fen !!}';
            let cleanFen = serverFen ? serverFen.replace(' resign', '') : null;
            if (cleanFen) { game.load(cleanFen); }
            currentFEN = game.fen();
        @else
            @if (!empty($room->fen))
                game.load('{!! $room->fen !!}');
            @endif
            currentFEN = game.fen();
        @endif

        // Best-effort "has a move already been made" flag, used only to
        // decide whether the very next move gets the "opening" chime
        // instead of a plain move/check sound.
        let hasMoved = currentFEN !== '{{ config('xiangqi.initial_fen') }}';

        // Has the game really begun? The clocks stay frozen until the first move. This is read from the
        // position (not from game.history()): game.load() wipes the history, so a page that was reloaded
        // or that just received the opponent's move over Echo would otherwise think nobody had moved.
        const INITIAL_FEN = '{{ config('xiangqi.initial_fen') }}';
        function clocksStarted() {
            if (coupGame) return game.ply() > 0;
            const now = game.fen().split(' '), start = INITIAL_FEN.split(' ');
            return now[0] !== start[0] || now[1] !== start[1];
        }

        // ---- Two players needed ----
        // A game begins, and its clocks start, only once both seats are filled by two different people.
        // The server enforces it (updateFEN answers 409 until then, so no clock can start); this block
        // only mirrors the rule: seats are kept with a heartbeat, the board stays locked and a banner
        // explains why. Once the first move is on the board the rule has done its job and heartbeats stop.
        const SEAT_SIDE = @json($mySide);
        const PRESENCE_URL = '{{ url('/api') }}/room/{{ $roomCode }}/presence';
        const PRESENCE_EVERY_MS = 6000;
        const MY_USER_ID = {{ (int) auth()->id() }};
        let playersReady = @json($seatsReady);
        let presenceTimer = null;

        // Browser match session id (same key findMatch uses). Invite-link players never went through
        // matchmaking, so create one on demand: it is what identifies an anonymous player's seat.
        function getGuestSessionId() {
            try {
                let id = sessionStorage.getItem('match_session_id');
                if (!id) {
                    id = (window.crypto && crypto.randomUUID) ? crypto.randomUUID().replace(/-/g, '')
                        : (Math.random().toString(36).slice(2) + Date.now().toString(36) + Math.random().toString(36).slice(2));
                    sessionStorage.setItem('match_session_id', id);
                }
                return id;
            } catch (e) { return ''; }
        }

        // May moves be made (and the clocks run)? Always yes once the game is under way or over.
        function playersPresent() {
            return playersReady || clocksStarted() || game.game_over() || timeUp;
        }

        function syncStartGate() {
            const waiting = !playersPresent();
            $('#zg-start-gate').toggleClass('d-none', !waiting);
            if (!waiting) $('.zg-wait').remove();
            // Nothing to resign from before the game has begun.
            if (waiting) {
                $('#resign').addClass('disabled').attr('aria-disabled', true);
            } else if (!timeUp && !game.game_over() && !game.fen().includes('resign')) {
                $('#resign').removeClass('disabled').removeAttr('aria-disabled');
            }
        }

        function setPlayersReady(ready) {
            ready = !!ready;
            if (ready === playersReady) return;
            playersReady = ready;
            syncStartGate();
        }

        function stopPresence() {
            if (presenceTimer) { clearInterval(presenceTimer); presenceTimer = null; }
        }

        function presenceData(extra) {
            const data = Object.assign({ side: SEAT_SIDE, session_id: getGuestSessionId() }, extra || {});
            if (MY_USER_ID) data.id = MY_USER_ID;
            return data;
        }

        function presenceBeat() {
            if (!SEAT_SIDE) return; // spectators sit nowhere
            if (clocksStarted() || game.game_over() || timeUp) { stopPresence(); return; }
            $.ajax({ type: 'POST', url: PRESENCE_URL, data: presenceData(), dataType: 'json', cache: false })
                .done(function (state) { setPlayersReady(state && state.ready); });
        }

        // A closing tab frees its seat at once (otherwise the seat expires on its own after a while).
        window.addEventListener('pagehide', function () {
            if (!SEAT_SIDE || clocksStarted() || game.game_over() || timeUp) return;
            try {
                const form = new FormData();
                Object.entries(presenceData({ leave: 1 })).forEach(function (kv) { form.append(kv[0], kv[1]); });
                navigator.sendBeacon(PRESENCE_URL, form);
            } catch (e) { /* best effort */ }
        });

        // Picks the right synthesized sound for the move that was just
        // applied to `game`. Checkmate/stalemate are left to updateStatus()
        // so they aren't doubled up with a plain "move" or "check" sound.
        function playMoveResultSound () {
            if (typeof XiangqiSound === 'undefined') return;
            if (game.in_checkmate() || game.in_draw()) return;
            if (!hasMoved) {
                hasMoved = true;
                XiangqiSound.playOpening();
                return;
            }
            if (game.in_check()) {
                XiangqiSound.playCheck();
                return;
            }
            // Inspect the last move to determine if a piece was taken
            const history = game.history({ verbose: true });
            if (history.length > 0) {
                const lastMove = history[history.length - 1];

                // Xiangqi.js sets a 'captured' property or a 'c' flag for captures
                if (lastMove.captured || (lastMove.flags && lastMove.flags.includes('c'))) {
                    XiangqiSound.playCapture();
                    return;
                }
            }
            XiangqiSound.playMove();
        }

        @if ($isHidden)
        // ---- Cờ úp: the server owns the hidden pieces, so it checks moves and turns them over ----
        const COUP_STATE_URL = '{{ url('/api') }}/room/{{ $roomCode }}/hidden-state';

        function coupApply(state, force) {
            // Ignore an answer that is older than what the board already shows.
            if (!force && state.ply < game.ply()) return;
            game.apply(state);
            board.position(game.fen(), true);
            coupMask.refresh();
            const last = game.history({ verbose: true }).pop();
            if (state.ply > coupShownPly) {
                if (last.revealed) coupMask.flip(last.to);
                playMoveResultSound();
            }
            coupShownPly = state.ply;
            board.refreshArrows();
            updateStatus();
        }

        function coupRefresh(force) {
            $.ajax({ type: 'GET', url: COUP_STATE_URL, dataType: 'json', cache: false })
                .done(function (state) { coupApply(state, force); });
        }

        function coupSend(roomCode, moveIccs) {
            const payload = { 'ma-phong': roomCode };
            if (game.resignedSide()) {
                payload.FEN = game.fen();
            } else {
                payload.move = moveIccs;
                payload.ply = game.ply() - 1; // moves played before this one
            }
            $.ajax({ type: 'POST', url: '{{ url('/api') }}/updateFEN', data: payload, dataType: 'json' })
                .done(function (data) { coupApply(data.state); })
                .fail(function () { coupRefresh(true); }) // refused or lost: back to the server's position
                .always(function () { if (window.ZigaTimer) ZigaTimer.refresh(); });
        }
        @endif

        function updateFenCode(roomCode, moveIccs) {
            @if ($isHidden)
            coupSend(roomCode, moveIccs);
            return;
            @endif
            @if ($role === 'watch')
                board.position(game.fen(), true);
                game.load(game.fen());
                $.ajax({
                    type: "POST",
                    url: '{{ url('/api') }}/updateFEN',
                    data: { 'ma-phong': roomCode, 'FEN': game.fen() },
                    dataType: 'text'
                });
            @else
                currentFEN = game.fen();
                expectedFEN = game.fen();
                const payload = { 'ma-phong': roomCode, 'FEN': game.fen() };
                if (moveIccs) { payload.move = moveIccs; }

                // Gọi API cập nhật FEN chạy ngầm
                $.ajax({
                    type: "POST",
                    url: '{{ url('/api') }}/updateFEN',
                    data: payload,
                    dataType: 'text'
                }).done(function() {
                    // The server has switched the clocks: show its values.
                    if (window.ZigaTimer) ZigaTimer.refresh();
                    // Chỉ đồng bộ kỳ phổ sau khi FEN đã lưu
                    if (kypho) { kypho.syncMoves('{{ url('/api') }}/readMoves/' + roomCode); }
                }).fail(function (xhr) {
                    // Refused (flag fell or game finished): go back to the server's position.
                    if (xhr.status !== 409 && xhr.status !== 400) return;
                    $.ajax({ type: 'GET', url: '{{ url('/api') }}/readFEN/' + roomCode, dataType: 'text', cache: false })
                        .done(function (fen) {
                            expectedFEN = null;
                            currentFEN = fen;
                            game.load(fen);
                            board.position(fen, true);
                            updateStatus();
                        });
                    if (window.ZigaTimer) ZigaTimer.refresh();
                });
            @endif
        }

        if (typeof Echo !== 'undefined') {
            Echo.channel('room.{{ $roomCode }}')
                .listen('.room.updated', (e) => {
                    if (window.ZigaTimer) ZigaTimer.refresh();
                    // The server announces the moment the second player sits down.
                    if (!playersPresent()) presenceBeat();
                    let newFEN = e.room.fen;
                    if (!newFEN) return;
                    @if ($isHidden)
                    coupRefresh();
                    return;
                    @endif

                    // -------------------------------------------------------------
                    // FIX RUBBER-BANDING (GIẬT CỤC CỜ)
                    // Bỏ qua bản tin FEN cũ do race condition của API updateFEN
                    // -------------------------------------------------------------
                    if (expectedFEN && newFEN !== expectedFEN && game.fen() === expectedFEN) {
                        return;
                    }
                    // Khi server trả về đúng FEN mới nhất, ta mở khóa
                    if (expectedFEN && newFEN === expectedFEN) {
                        expectedFEN = null;
                    }

                    // So sánh phần vị trí quân cờ (bỏ qua lượt đi, đếm số bước ở đuôi FEN)
                    let newBoardState = newFEN.split(' ')[0];
                    let currentBoardState = game.fen().split(' ')[0];

                    if (newBoardState !== currentBoardState) {
                        currentFEN = newFEN;
                        game.load(newFEN);
                        board.position(newFEN, true); // Animate di chuyển quân cờ

                        if (!newFEN.includes('resign')) {
                            playMoveResultSound();
                        }

                        if (typeof kypho !== 'undefined' && kypho !== null) {
                            kypho.syncMoves('{{ url('/api') }}/readMoves/{{ $roomCode }}');
                        }
                    } else {
                        // Thế cờ giống hệt, chỉ cập nhật trạng thái logic ngầm,
                        // KHÔNG gọi board.position() để tránh UI bị nháy (micro-stutter)
                        currentFEN = newFEN;
                        if (newFEN !== game.fen()) {
                            game.load(newFEN);
                        }
                    }
                    updateStatus();
                });
        }

        @if ($role !== 'watch')
        function updateResult(roomCode, result) {
            if (alertShown) return;
            alertShown = true;
            @if($isRegisteredPlayer)
                let successMsg = '{{ __("Trận đấu kết thúc") }}';
                $.ajax({
                    type: "POST",
                    url: '{{ url('/api') }}/updateResult',
                    data: { 'ma-phong': roomCode, 'result': result, 'id': '{{ auth()->id() }}', 'lang': '{{ __('vi') }}' },
                    dataType: 'json'
                }).done(function(data) {
                    if (data && data.success) successMsg = data.success;
                    if (data && data.karma) successMsg += buildKarmaMessage(data.karma);
                }).always(function() {
                    bootbox.alert({
                        message: successMsg,
                        size: 'small',
                        centerVertical: true,
                        closeButton: false,
                        locale: '{{ __("vi") }}',
                        buttons: { ok: { className: 'btn-danger pulse-red' } },
                        callback: function () {
                            $.ajax({
                                type: "POST",
                                url: '{{ url('/api') }}/updateElo',
                                data: { 'ma-phong': roomCode, 'result': result },
                                dataType: 'json'
                            }).always(function(){
                                @if ($canRematch)
                                // Stay on the page: the rematch panel is always shown after the match
                                // (it is idempotent, and may already be visible from updateStatus()).
                                showRematchPanel();
                                @else
                                setTimeout(function(){
                                    @if (!isset($room->tournament_id))
                                    window.location.href = "{{ localized_url('app.dashboard') }}";
                                    @else
                                    window.location.href = "{{ localized_url('tournaments.show', ['slug' => $tournament->slug ?? '']) }}";
                                    @endif
                                }, 500);
                                @endif
                            });
                        }
                    });
                });
            @else
                let sideMsg = '{{ __("Trận đấu kết thúc") }}';
                $.ajax({
                    type: "POST",
                    url: '{{ url('/api') }}/updateSideResult',
                    data: { 'ma-phong': roomCode, 'result': result, 'lang': '{{ __('vi') }}', 'side': '{{ $updateSide ?? (in_array($role, ['host', 'red'], true) ? 'red' : 'black') }}' },
                    dataType: 'json'
                }).done(function(data) {
                    if (data && data.success) sideMsg = data.success;
                }).always(function() {
                    bootbox.alert({
                        message: sideMsg,
                        size: 'small',
                        centerVertical: true,
                        closeButton: false,
                        locale: '{{ __("vi") }}',
                        buttons: { ok: { className: 'btn-danger pulse-red' } },
                        callback: function () {
                            // No redirect to the lobby: stay on the finished game. Guests who still
                            // have their match session are offered a rematch.
                            @if ($canRematch)
                            showRematchPanel();
                            @endif
                        }
                    });
                });
            @endif
        }
        @endif

        function removeGreySquares () { $('#ban-co .square-2b8ce').removeClass('highlight'); }
        function greySquare (square) { $('#ban-co .square-' + square).addClass('highlight'); }

        function onDragStart (source, piece) {
            @if ($role === 'watch')
                return false;
            @else
                {{-- Disable drag in tournament mode if room lacks 2 players --}}
                @if (isset($room->tournament_id) && (!isset($room->host_id) || !isset($room->guest_id)))
                    return false;
                @endif

                if (game.game_over() || timeUp) return false;
                // No move before both players are in the room.
                if (!playersPresent()) return false;
                if (typeof systemPaused !== 'undefined' && systemPaused) return false;
                if ((game.turn() === 'r' && piece.search(/^b/) !== -1) || (game.turn() === 'b' && piece.search(/^r/) !== -1)) return false;
                if ((board.orientation() == 'red' && game.turn() === 'b') || (board.orientation() == 'black' && game.turn() === 'r')) return false;
            @endif
        }

        function onDrop (source, target) {
            removeGreySquares();
            let move = game.move({ from: source, to: target });
            @if ($role === 'watch')
                updateStatus();
            @else
                if (move !== null) { lastMoveIccs = move.iccs; } else { return 'snapback'; }
                // Cờ úp: nothing is decided until the server has turned the piece over.
                if (!coupGame) updateStatus();
            @endif
        }

        function onMouseoverSquare (square, piece) {
            let moves = game.moves({ square: square, verbose: true });
            if (moves.length === 0) return;
            greySquare(square);
            for (let i = 0; i < moves.length; i++) { greySquare(moves[i].to); }
        }

        function onMouseoutSquare (square, piece) { removeGreySquares(); }

        function onSnapEnd () {
            if (!coupGame) playMoveResultSound();
            updateFenCode('{{ $roomCode }}', lastMoveIccs);
            lastMoveIccs = null;
        }

        @if ($canRematch)
        // ---- Rematch ----
        // A finished room is immutable, so an accepted rematch creates a new room
        // (colours swapped) and both players are sent to it.
        const REMATCH_URL = '{{ url('/api') }}/room/{{ $roomCode }}/rematch';
        // Only selects the room URL family used after the rematch: 'user' = /host + /guest rooms
        // (invite + logged-in matchmaking), 'guest' = /red + /black rooms (anonymous matchmaking).
        const REMATCH_MODE = '{{ in_array($role, ['host', 'guest'], true) ? 'user' : 'guest' }}';
        // Colour in THIS room; colours swap in the rematch room.
        const MY_SIDE = '{{ in_array($role, ['host', 'red']) ? 'red' : 'black' }}';
        // MY_USER_ID and getGuestSessionId() are defined in "Two players needed" above.
        // Every call sends everything the server may need: user id (if logged in), the session id and
        // the seat this page was opened for. The server picks/claims the seat (resolveRematchSide).
        function rematchIdentity() {
            const identity = { side: MY_SIDE, session_id: getGuestSessionId() };
            if (MY_USER_ID) identity.id = MY_USER_ID;
            return identity;
        }
        const T_REMATCH = @json(__("Đấu lại"));
        const T_REMATCH_WAITING = @json(__("Đã gửi lời mời đấu lại. Đang chờ đối thủ..."));
        const T_REMATCH_INCOMING = @json(__("Đối thủ muốn đấu lại!"));
        const T_REMATCH_DECLINED = @json(__("Đối thủ đã từ chối đấu lại."));
        const T_REMATCH_STARTING = @json(__("Đang chuyển sang ván mới..."));
        const T_REMATCH_ERROR = @json(__("Không thể đấu lại lúc này"));
        const T_ACCEPT = @json(__("Chấp nhận"));
        const T_DECLINE = @json(__("Từ chối"));
        const T_CANCEL_INVITE = @json(__("Hủy lời mời"));
        const T_LEAVE = @json(__("Về trang chính"));
        const REMATCH_HOME_URL = '{{ localized_url('home') }}';

        let rematchState = 'idle'; // idle | waiting | incoming | declined | closed | error | redirecting
        let rematchPanelVisible = false;
        var rematchGameOverHandled = false;

        function renderRematch() {
            const $p = $('#rematch-panel');
            if (!rematchPanelVisible || !$p.length) return;
            const $leave = $('<a class="btn btn-dark text-light m-1"></a>').attr('href', REMATCH_HOME_URL)
                .append('<i class="fad fa-home"></i> ').append(document.createTextNode(T_LEAVE));
            const btn = function (cls, icon, label, handler) {
                return $('<button type="button" class="btn m-1"></button>').addClass(cls)
                    .append('<i class="' + icon + '"></i> ').append(document.createTextNode(label)).on('click', handler);
            };
            const msg = function (text) { return $('<p class="text-light lead mb-2"></p>').text(text); };

            const wasHidden = $p.hasClass('d-none');
            $p.empty().removeClass('d-none');
            if (rematchState === 'redirecting') {
                $p.append(msg(T_REMATCH_STARTING));
            } else if (rematchState === 'waiting') {
                $p.append(msg(T_REMATCH_WAITING))
                  .append(btn('btn-dark text-light', 'fad fa-times', T_CANCEL_INVITE, function () { rematchCall('decline'); }))
                  .append($leave);
            } else if (rematchState === 'incoming') {
                $p.append(msg(T_REMATCH_INCOMING))
                  .append(btn('btn-danger pulse-red', 'fad fa-check', T_ACCEPT, function () { rematchCall('accept'); }))
                  .append(btn('btn-dark text-light', 'fad fa-times', T_DECLINE, function () { rematchCall('decline'); }))
                  .append($leave);
            } else if (rematchState === 'declined' || rematchState === 'closed' || rematchState === 'error') {
                if (rematchState === 'declined') $p.append(msg(T_REMATCH_DECLINED));
                if (rematchState === 'error') $p.append(msg(T_REMATCH_ERROR));
                if (rematchState === 'error') {
                    $p.append(btn('btn-danger', 'fad fa-redo', T_REMATCH, function () { rematchCall('request'); }));
                }
                $p.append($leave);
            } else {
                $p.append(btn('btn-danger pulse-red', 'fad fa-redo', T_REMATCH, function () { rematchCall('request'); }))
                  .append($leave);
            }
            // The panel is above the board: make sure a player scrolled down at the board still sees it.
            if (wasHidden || rematchState === 'incoming') {
                try { $p[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) { $p[0].scrollIntoView(); }
            }
        }

        // Always shows the panel once the match is over. Whether a rematch is possible is decided by
        // the server when it is requested (a failure shows the error state with a retry/leave button).
        function showRematchPanel() {
            if (rematchPanelVisible) return;
            rematchPanelVisible = true;
            renderRematch();
        }

        // Called as soon as the game is over (checkmate, draw, resign...), once.
        function onGameOverRematch() {
            if (rematchGameOverHandled) return;
            rematchGameOverHandled = true;
            showRematchPanel();
        }

        function rematchRedirect(newCode) {
            if (!newCode || rematchState === 'redirecting') return;
            rematchState = 'redirecting';
            renderRematch();
            // Colours swap: the old black player is red/host in the new room.
            const newSide = MY_SIDE === 'red' ? 'black' : 'red';
            if (REMATCH_MODE === 'user') {
                window.location.href = newSide === 'red' ? xqHostRoomUrl(newCode) : xqGuestRoomUrl(newCode);
            } else {
                window.location.href = newSide === 'red' ? xqRedRoomUrl(newCode) : xqBlackRoomUrl(newCode);
            }
        }

        function rematchCall(action) {
            $('#rematch-panel button').prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: REMATCH_URL,
                data: Object.assign({ action: action }, rematchIdentity()),
                dataType: 'json'
            }).done(function (data) {
                if (data.status === 'accepted') {
                    rematchRedirect(data.new_code);
                } else if (data.status === 'requested') {
                    rematchState = 'waiting';
                    renderRematch();
                } else if (data.status === 'declined') {
                    rematchState = (rematchState === 'incoming') ? 'closed' : 'idle';
                    renderRematch();
                } else {
                    rematchState = 'error';
                    renderRematch();
                }
            }).fail(function () {
                rematchState = 'error';
                renderRematch();
            });
        }

        if (typeof Echo !== 'undefined') {
            Echo.channel('rematch.{{ $roomCode }}').listen('.rematch.updated', function (e) {
                const mine = e.by === MY_SIDE;
                if (e.status === 'requested') {
                    rematchState = mine ? 'waiting' : 'incoming';
                } else if (e.status === 'accepted') {
                    rematchRedirect(e.newCode);
                    return;
                } else if (e.status === 'declined') {
                    rematchState = mine ? 'closed' : 'declined';
                } else if (e.status === 'cancelled') {
                    rematchState = 'idle';
                }
                renderRematch();
            });
        }
        @endif

        // Refreshes the two seats (avatar, name, online dot). The endpoint answers with
        // <span class="host-title"> (red seat) and <span class="guest-title"> (black seat).
        function updatePlayersTitle() {
            $.ajax({
                type: "POST",
                url: '{{ url('/api') }}/renderPlayersTitle',
                data: { 'ma-phong': '{{ $roomCode }}' },
                dataType: 'text'
            }).done(function(data){
                const $res = $('<div>').html(data);
                [['red', '.host-title'], ['black', '.guest-title']].forEach(function (pair) {
                    const html = $res.find(pair[1]).first().html();
                    const $player = $('[data-seat-player="' + pair[0] + '"]');
                    // Still empty (the endpoint only returns the waiting dots): keep the placeholder.
                    if (!html || !$player.length || html.indexOf('avatar-frame') === -1) return;
                    if ($player.data('raw') === html) return;
                    $player.data('raw', html).html(html);
                    $player.find('[data-toggle="tooltip"]').each(function () { try { $(this).tooltip(); } catch (e) {} });
                    $player.closest('.zg-seat').attr('data-filled', 1).find('.zg-wait').remove();
                });
            });
        }

        @if (isset($room->host_id))
        const updatePlayers = setInterval(function() { updatePlayersTitle(); }, 5000);
        updatePlayersTitle();
        @endif

        // ---- PvP UX helpers: last-move highlight, turn banner, tab title ----
        const baseTitle = document.title;
        const T_YOUR_TURN = @json(__("Đến lượt bạn"));
        const T_WAITING = @json(__("Chờ đối thủ đi"));
        const T_TURN_OF = @json(__("Lượt của"));
        const T_OVER = @json(__("Hết trận"));

        function markLastMove() {
            $('#ban-co .square-2b8ce').removeClass('last-move-from last-move-to');
            const h = game.history({ verbose: true });
            if (!h.length) return;
            const m = h[h.length - 1];
            $('#ban-co .square-' + m.from).addClass('last-move-from');
            $('#ban-co .square-' + m.to).addClass('last-move-to');
        }

        function updateTurnBanner() {
            // The banner is optional (the Ziga table has none): seats and clocks below must still be driven.
            const $b = $('#pvp-turn-banner');
            // Moves on the board prove both players are here, whatever the seat markup said at render time.
            if (clocksStarted() || game.game_over()) $('.zg-wait').remove();
            syncStartGate();
            const turnName = game.turn() === 'r' ? '{{ __("Đỏ") }}' : '{{ __("Đen") }}';
            let state = 'idle', text = '';
            if (timeUp || game.game_over() || game.fen().includes('resign')) {
                state = 'over'; text = T_OVER;
            @if ($role === 'watch')
            } else {
                state = game.turn() === 'r' ? 'red' : 'black';
                text = T_TURN_OF + ' ' + turnName;
            }
            @else
            } else if ((board.orientation() === 'red' && game.turn() === 'r') || (board.orientation() === 'black' && game.turn() === 'b')) {
                state = 'mine'; text = T_YOUR_TURN + ' (' + turnName + ')';
            } else {
                state = 'theirs'; text = T_WAITING + '…';
            }
            @endif
            $b.attr('data-state', state);
            // Ziga-style turn ring: the seat of the side to move glows, nobody does once the game is over.
            const turnSide = (state === 'over' || state === 'idle') ? null : (game.turn() === 'r' ? 'red' : 'black');
            $('.zg-seat').each(function () { $(this).toggleClass('is-turn', $(this).attr('data-seat') === turnSide); });
            // The server decides whose clock runs; once the board shows the game is over, stop counting here.
            if (window.ZigaTimer) ZigaTimer.hold(state === 'over');
            $('#pvp-turn-text').text(text);
            document.title = (state === 'mine' ? '● ' + T_YOUR_TURN + ' · ' : '') + baseTitle;
        }

        (function watchConnection() {
            try {
                const conn = Echo.connector.pusher.connection;
                const set = function (st) { $('#pvp-conn').attr('data-state', st).attr('title', st === 'ok' ? '{{ __("Đã kết nối") }}' : '{{ __("Mất kết nối, đang thử lại...") }}'); };
                conn.bind('connected', function () { set('ok'); });
                conn.bind('connecting', function () { set('bad'); });
                conn.bind('unavailable', function () { set('bad'); });
                conn.bind('disconnected', function () { set('bad'); });
            } catch (e) { /* Echo not ready: indicator stays neutral */ }
        })();

        function updateStatus () {
            var status = ''
            var moveColor = '{{ __("Đỏ") }}'
            if (game.turn() === 'b') moveColor = '{{ __("Đen") }}'

            if (game.in_checkmate()) {
                status = moveColor + ' {{ __("bị chiếu bí") }}';
                @if ($role !== 'watch')
                    if (game.turn() === 'b') {
                        @if($role === 'random') updateResult('{{ $roomCode }}', '1'); @else setTimeout(function() { updateResult('{{ $roomCode }}', '1'); }, 1000); @endif
                    } else if (game.turn() === 'r') {
                        @if($role === 'random') updateResult('{{ $roomCode }}', '-1'); @else setTimeout(function() { updateResult('{{ $roomCode }}', '-1'); }, 1000); @endif
                    }
                @endif
            } else if (game.in_draw()) {
                status = '{{ __("Hòa") }}';
                @if ($role !== 'watch')
                    @if($role === 'random') updateResult('{{ $roomCode }}', '0'); @else setTimeout(function() { updateResult('{{ $roomCode }}', '0'); }, 1000); @endif
                @endif
            } else {
                status = moveColor
                if (game.game_over() && !game.in_draw() && !game.fen().includes('resign')) {
                    @if ($role !== 'watch')
                        if (game.turn() === 'b') {
                            @if($role === 'random') updateResult('{{ $roomCode }}', '1'); @else setTimeout(function() { updateResult('{{ $roomCode }}', '1'); }, 1000); @endif
                        } else if (game.turn() === 'r') {
                            @if($role === 'random') updateResult('{{ $roomCode }}', '-1'); @else setTimeout(function() { updateResult('{{ $roomCode }}', '-1'); }, 1000); @endif
                        }
                    @endif
                }
                if (game.in_check()) {
                    status += ', ' + moveColor + ' {{ __("đang bị chiếu") }}'
                    if ((board.orientation() == 'red' && game.turn() === 'r') || (board.orientation() == 'black' && game.turn() === 'b')) {
                        $('#checkmateText').show();
                    }
                } else {
                    $('#checkmateText').hide();
                }
            }

            if (game.turn() === 'r') {
                $('#game-status').removeClass('black').addClass('red');
            } else if (game.turn() === 'b') {
                $('#game-status').removeClass('red').addClass('black');
            }

            $('#game-status').html(status);
            $('#header-status').html(': '+status);

            if (game.game_over()) {
                if (!hasGameOverSound) {
                    hasGameOverSound = true;
                    if (game.in_checkmate()) {
                        XiangqiSound.playCheckmate();
                    } else {
                        XiangqiSound.playStalemate();
                    }
                }
                $('#game-over').removeClass('d-none').addClass('d-inline-block').html('<i class="fad fa-flag-checkered"></i> {{ __("Hết trận") }}');
                $('#header-status').html(': '+status+' - {{ __("Hết trận") }}');
                @if ($canRematch)
                onGameOverRematch();
                @endif

                if (typeof Echo !== 'undefined') { Echo.leave('room.{{ $roomCode }}'); }
                @if (isset($room->host_id))
                clearInterval(updatePlayers);
                @endif
            }

            if (game.fen().includes('resign') && !resignAlertShown) {
                resignAlertShown = true;
                $('#header-status').html(': '+status+' - {{ __("Đã bỏ cuộc") }}');
                let resignResult = (game.fen().includes('resign-black')) ? '1' : (game.fen().includes('resign-red') ? '-1' : (board.orientation() === 'black' ? '1' : '-1'));

                bootbox.alert({
                    message: '<i class="fad fa-flag-checkered"></i> {{ __("Đã bỏ cuộc") }}',
                    locale: '{{ __("vi") }}',
                    centerVertical: true,
                    closeButton: false,
                    size: 'small',
                    buttons: { ok: { className: 'btn-danger pulse-red' } },
                    @if ($role !== 'watch')
                    callback: function() { updateResult('{{ $roomCode }}', resignResult); }
                    @endif
                });
                $('#game-over').html('<i class="fad fa-flag-checkered"></i> {{ __("Đã bỏ cuộc") }}');
                $('#resign').addClass('disabled').attr('aria-disabled', true);
                @if ($canRematch)
                onGameOverRematch();
                @endif
            }

            paintTimeUp();
            markLastMove();
            updateTurnBanner();
            if (kypho) { kypho.updateControls(); }
        }

        let config = {
            @if ($role === 'watch')
                draggable: false,
                position: cleanFen ? cleanFen : 'start',
                orientation: "{{ str_contains($room->fen, ' r ') ? 'red' : 'black' }}",
            @else
                @if ($role === 'random')
                    draggable: true,
                    position: coupGame ? game.fen() : 'start',
                @else
                    {{-- Disable draggable config in tournament mode if room lacks 2 players --}}
                    draggable: {{ (isset($room->tournament_id) && (!isset($room->host_id) || !isset($room->guest_id))) ? 'false' : 'true' }},
                    position: game.fen(),
                @endif
                orientation: "{{ $orientation }}",
            @endif
            onDragStart: onDragStart,
            onDrop: onDrop,
            onSnapEnd: onSnapEnd,
            showNotation: true,
            // Rooms can be opened mid-game, so captures are counted against the opening setup.
            capturedBaseline: '{{ config('xiangqi.initial_fen') }}'
        };

        config.clickMovesEnabled = config.draggable;
        config.draggable = false;
        if (coupGame) config.capturedLost = () => coupGame.lost();
        board = Xiangqiboard('ban-co', config);
        @if ($isHidden)
        coupMask = CoUp.attachBoard(board, game, {
            element: 'ban-co',
            pieceUrl: code => typeof config.pieceTheme === 'function' ? config.pieceTheme(code) : config.pieceTheme.replace('{piece}', code)
        });
        @endif
        initBoardClickInteraction(board, game, config);
        $(window).resize(board.resize);
        // The move record replays normal xiangqi rules, which Cờ úp moves do not follow.
        if (!coupGame) {
            kypho = KyPho.initRoom({
                board: board,
                startFen: '{{ config('xiangqi.initial_fen') }}',
                isLive: function() { return !game.game_over() && !timeUp; }
            });
        }

        if (kypho) { kypho.syncMoves('{{ url('/api') }}/readMoves/{{ $roomCode }}'); }
        // ---- Time up (public/js/ziga-timer.js) ----
        // The server owns the clocks (table room_timers). When a clock runs out, the side that still has
        // time WINS; the server records the result, and this page shows it and locks the board.
        const T_TIME_UP = @json(__("Hết giờ"));
        const T_WINS = @json(__("thắng"));
        const T_RED = @json(__("Đỏ"));
        const T_BLACK = @json(__("Đen"));
        let timeUpResult = null; // 'red' | 'black'

        function paintTimeUp() {
            if (!timeUp) return;
            const who = (timeUpResult === 'red' ? T_RED : T_BLACK) + ' ' + T_WINS;
            $('#game-over').removeClass('d-none').addClass('d-inline-block').html('<i class="fad fa-flag-checkered"></i> ' + T_TIME_UP);
            $('#header-status').text(': ' + T_TIME_UP + ' - ' + who);
            $('#checkmateText').hide();
            $('#resign').addClass('disabled').attr('aria-disabled', true);
        }

        function onTimeUp(info) {
            if (timeUp) return;
            timeUp = true;
            timeUpResult = info.result;
            removeGreySquares();
            if (!hasGameOverSound) {
                hasGameOverSound = true;
                if (typeof XiangqiSound !== 'undefined' && !info.restored) XiangqiSound.playCheckmate();
            }
            paintTimeUp();
            updateTurnBanner();
            @if ($canRematch)
            onGameOverRematch();
            @endif
            @if ($role !== 'watch')
            // Same codes as checkmate: '1' = red wins, '-1' = black wins. A page opened after the
            // game had already ended does not report it again.
            if (!info.restored) updateResult('{{ $roomCode }}', timeUpResult === 'red' ? '1' : '-1');
            @endif
            if (kypho) { kypho.updateControls(); }
        }
        document.addEventListener('zigatimer:timeout', function (e) { onTimeUp(e.detail); });

        // Ziga-style seat timers: mount before the first updateStatus() so hold() finds them.
        if (window.ZigaTimer) {
            ZigaTimer.init({ url: '{{ url('/api') }}/room/{{ $roomCode }}/timer', seconds: {{ (int) config('xiangqi.clock_seconds', 900) }} });
        }
        updateStatus();

        @if ($role !== 'watch')
        // Take the seat now, then keep it until the game has begun.
        presenceBeat();
        presenceTimer = setInterval(presenceBeat, PRESENCE_EVERY_MS);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) presenceBeat(); });
        @endif

        @if ($role !== 'watch')
        $('#resign').on('click', function(e) {
            e.preventDefault();
            if ($(this).hasClass('disabled') || game.game_over()) return;
            bootbox.confirm({
                title: '<i class="fad fa-flag"></i> {{ __("Bạn chắc chắn muốn bỏ cuộc?") }}',
                message: '{{ __("Bạn sẽ bị xử thua ván này.") }}',
                centerVertical: true,
                closeButton: false,
                size: 'small',
                locale: '{{ __("vi") }}',
                buttons: {
                    confirm: { label: '<i class="fad fa-flag"></i> {{ __("Bỏ cuộc") }}', className: 'btn-danger' },
                    cancel: { label: '{{ __("Chơi tiếp") }}', className: 'btn-dark text-light' }
                },
                callback: function(ok) {
                    if (!ok) return;
                    game.load(game.fen() + ' resign-' + board.orientation());
                    updateFenCode('{{ $roomCode }}');
                    updateStatus();
                }
            });
        });
        @endif

        @if ($role === 'host' || $role === 'red')
            @if (isset($room->host_id) && auth()->id() == $room->host_id)
            $('#choi').removeClass('pulse-red').addClass('disabled');
            @endif
        @elseif ($role === 'guest' || $role === 'black')
            @if (isset($room->guest_id) && auth()->id() == $room->guest_id)
            $('#choi').removeClass('pulse-red').addClass('disabled');
            @endif
        @endif

        const style = document.createElement('style');
        style.textContent = `
            .fa-spinner { margin-left: 5px; }
            .disabled { opacity: 0.5; pointer-events: none; }
            .highlight { background-color: rgba(var(--xq-fx-glow-rgb), 0.55) !important; }
        `;
        document.head.appendChild(style);
    </script>
@endsection
