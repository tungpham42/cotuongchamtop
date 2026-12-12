{{--
    Game clocks (10 min + 2 min per move), Ziga style.

    Markup lives in timerPlaque.blade.php and is rendered inside each player seat
    (room/seat.blade.php), under the player's name. This partial outputs, ONCE per page (@once):
      - the clock styles (themed only through the --xq-* tokens from criticalCSS / themes.css:
        board theme -> surfaces / wood / side colours, pieces theme -> accent), and
      - the clock script (server-synced countdown, per-move bar, low-time states).

    Turn switching needs no hook in the room page: the script watches the .is-turn ring that
    room_master's updateTurnBanner() toggles on the seats. When the viewer's own seat loses the turn
    the viewer has just moved, so switchTurn() is sent; when no seat has the turn any more the game is
    over and the clocks freeze. window.switchTurn / window.freezeTimer stay available for other pages.

    Needs: $roomCode; $role ('watch' = spectator: clocks are display-only).
    Legacy: $timerPart = 'top' | 'bottom' still renders the old stand-alone plaque wrappers.
--}}
@php
    $timerPart = $timerPart ?? null;
    $timerBottomSide = ($orientation ?? 'red') === 'black' ? 'black' : 'red';
    $timerTopSide = $timerBottomSide === 'red' ? 'black' : 'red';
@endphp

@if ($timerPart === 'top')
    <div class="royal-timer royal-timer-top" data-position="top">
        @include('layouts.partials.timerPlaque', ['timerSide' => $timerTopSide, 'timerMine' => false])
    </div>
@elseif ($timerPart === 'bottom')
    <div class="royal-timer royal-timer-bottom" data-position="bottom">
        @include('layouts.partials.timerPlaque', ['timerSide' => $timerBottomSide, 'timerMine' => true])
        <div id="timer-caption" class="timer-caption" role="status" aria-live="polite">
            <i class="fas fa-circle-notch fa-spin"></i> <span>{{ __("Đang chờ đối thủ vào phòng...") }}</span>
        </div>
    </div>
@endif

@once
<style>
    /* ==========================================================================
       ZIGA CLOCK PLAQUE
         [ seal ]( 14:56 )      round general's seal overlapping a dark wooden plank
         ▬▬▬▬▬▬▬▬▬▬ 2:00        slim per-move bar
       Colours come ONLY from the theme tokens, no colour is hard-coded:
         plank / text   --xq-surface-*, --xq-accent*, --xq-highlight   (accent follows the pieces set)
         seals          --xq-arrow-red-* / --xq-arrow-black-*, --xq-piece-filter  (per-theme side colours)
         glow / danger  --xq-glow-rgb, --xq-ember, --xq-primary-light, --xq-crimson, --xq-shadow-rgb
       so every data-board-theme x data-pieces-theme combination restyles the clock automatically.
       ========================================================================== */
    .ptimer {
        --pt-seal: 34px;
        --pt-plank-h: 27px;
        --pt-overlap: 15px;
        position: relative;
        box-sizing: border-box;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        grid-template-areas: "seal clock" "move move";
        align-items: center;
        row-gap: 5px;
        width: 100%;
        max-width: 170px;
        margin: 0 auto;
        color: var(--xq-accent-hi);
        user-select: none;
        -webkit-user-select: none;
        transition: opacity .3s ease, filter .3s ease;
    }

    /* ---------- Seal (帥 / 將) ---------- */
    .pt-seal {
        grid-area: seal;
        position: relative;
        z-index: 2;
        display: grid;
        place-items: center;
        box-sizing: border-box;
        width: var(--pt-seal);
        height: var(--pt-seal);
        border-radius: 50%;
        border: 2px solid var(--xq-accent);
        font-family: "Texturina", "Noto Sans SC", "Noto Sans JP", serif;
        font-size: calc(var(--pt-seal) * .52);
        font-weight: 900;
        line-height: 1;
        filter: var(--xq-piece-filter, none);
        box-shadow: 0 0 0 1px rgba(var(--xq-shadow-rgb), .7),
                    0 2px 5px rgba(var(--xq-shadow-rgb), .6);
        transition: box-shadow .3s ease, transform .3s ease;
    }
    .red-glass .pt-seal {
        color: var(--xq-arrow-red-1);
        text-shadow: 0 1px 2px var(--xq-arrow-red-edge);
        background: radial-gradient(circle at 35% 30%, var(--xq-arrow-red-2), var(--xq-arrow-red-3) 70%, var(--xq-arrow-red-edge));
    }
    .black-glass .pt-seal {
        color: var(--xq-arrow-black-1);
        text-shadow: 0 1px 2px rgba(var(--xq-shadow-rgb), .85);
        background: radial-gradient(circle at 35% 30%, var(--xq-arrow-black-2), var(--xq-arrow-black-3) 75%);
    }

    /* ---------- Plank with the time ---------- */
    .ptimer .clock {
        grid-area: clock;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
        height: var(--pt-plank-h);
        min-width: 0;
        margin-left: calc(var(--pt-overlap) * -1);
        padding: 0 10px 0 calc(var(--pt-overlap) + 6px);
        border: 1px solid var(--xq-accent);
        border-radius: 4px;
        overflow: hidden;
        font-family: inherit;
        font-variant-numeric: tabular-nums;
        font-size: .95rem;
        font-weight: 800;
        line-height: 1;
        letter-spacing: .5px;
        white-space: nowrap;
        color: var(--xq-accent-hi);
        text-shadow: 0 1px 2px rgba(var(--xq-shadow-rgb), .85);
        background: linear-gradient(180deg, var(--xq-surface-hi), var(--xq-surface-deep));
        box-shadow: 0 0 0 1px rgba(var(--xq-shadow-rgb), .6) inset,
                    0 2px 4px rgba(var(--xq-shadow-rgb), .5);
        transition: color .3s ease, border-color .3s ease, box-shadow .3s ease;
    }
    .ptimer .clock::before { /* glossy top edge */
        content: "";
        position: absolute;
        inset: 0 0 50% 0;
        background: linear-gradient(to bottom, rgba(var(--xq-highlight-rgb), .14), rgba(var(--xq-highlight-rgb), 0));
        pointer-events: none;
    }

    /* The label / "you" tag are redundant inside a seat (the side chip says it); the lantern dot is kept. */
    .pt-body, .pt-head { display: contents; }
    .ptimer .label, .ptimer .pt-you { display: none; }
    .pt-turn {
        position: absolute;
        top: calc((var(--pt-seal) - var(--pt-plank-h)) / 2 - 3px);
        right: -3px;
        z-index: 3;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: rgba(var(--xq-highlight-rgb), .25);
        box-shadow: 0 0 0 1px rgba(var(--xq-shadow-rgb), .6);
        transition: background .3s ease, box-shadow .3s ease;
    }

    /* ---------- Per-move bar ---------- */
    .pt-move {
        grid-area: move;
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 0 2px;
    }
    .pt-bar {
        flex: 1 1 auto;
        height: 5px;
        border-radius: 999px;
        overflow: hidden;
        background: rgba(var(--xq-shadow-rgb), .65);
        box-shadow: inset 0 1px 2px rgba(var(--xq-shadow-deep-rgb, var(--xq-shadow-rgb)), .9);
    }
    .pt-bar > i {
        display: block;
        width: 100%;
        height: 100%;
        border-radius: inherit;
        transform-origin: left center;
        background: linear-gradient(90deg, var(--xq-accent-lo), var(--xq-accent-hi));
        box-shadow: 0 0 6px rgba(var(--xq-glow-rgb), .5);
        transition: background .3s ease, box-shadow .3s ease;
    }
    .ptimer .move-clock {
        flex: none;
        min-width: 3ch;
        text-align: right;
        font-variant-numeric: tabular-nums;
        font-size: .68rem;
        font-weight: 700;
        color: var(--xq-accent-hi);
        opacity: .8;
    }
    .ptimer[data-level="warn"] .pt-bar > i {
        background: linear-gradient(90deg, var(--xq-accent-lo), var(--xq-ember, var(--xq-accent-hi)));
    }
    .ptimer[data-level="danger"] .pt-bar > i {
        background: linear-gradient(90deg, var(--xq-crimson, var(--xq-primary)), var(--xq-primary-light, var(--xq-ember)));
        box-shadow: 0 0 8px rgba(var(--xq-fx-capture-rgb, var(--xq-ember-rgb)), .8);
    }

    /* ---------- Idle (match running, not this side's move) ---------- */
    .ptimer:not(.active):not(.paused-offline):not(.finished) {
        opacity: .82;
        filter: saturate(.85);
    }

    /* ---------- Active: the plank and the seal light up ---------- */
    .ptimer.active .clock {
        color: var(--xq-highlight);
        border-color: var(--xq-accent-hi);
        box-shadow: 0 0 0 1px rgba(var(--xq-shadow-rgb), .6) inset,
                    0 0 12px rgba(var(--xq-glow-rgb), .65);
        animation: ptGlow 1.6s ease-in-out infinite;
    }
    .ptimer.active .pt-seal {
        border-color: var(--xq-accent-hi);
        box-shadow: 0 0 0 1px rgba(var(--xq-shadow-rgb), .7),
                    0 0 14px 2px rgba(var(--xq-glow-rgb), .7);
    }
    .ptimer.active .pt-turn {
        background: var(--xq-accent-hi);
        box-shadow: 0 0 8px 2px rgba(var(--xq-glow-rgb), .85);
        animation: ptPulse 1.2s ease-in-out infinite;
    }

    /* ---------- Low time (<= 60 s in total) / critical (<= 10 s on the move or in total) ---------- */
    .ptimer.low .clock { color: var(--xq-ember, var(--xq-accent-hi)); }
    .ptimer.critical.active .clock {
        color: var(--xq-primary-light, var(--xq-ember));
        border-color: var(--xq-primary-light, var(--xq-ember));
        box-shadow: 0 0 0 1px rgba(var(--xq-shadow-rgb), .6) inset,
                    0 0 14px rgba(var(--xq-fx-capture-rgb, var(--xq-ember-rgb)), .8);
        animation: ptThrob .6s ease-in-out infinite alternate;
    }

    /* ---------- Waiting for the opponent / finished ---------- */
    .ptimer.paused-offline {
        opacity: .55;
        filter: grayscale(.6);
        pointer-events: none;
    }
    .ptimer.finished { opacity: .9; filter: saturate(.9); }
    .ptimer.expired .clock {
        color: var(--xq-primary-light, var(--xq-ember));
        border-color: var(--xq-primary-light, var(--xq-ember));
    }

    /* ---------- Legacy stand-alone wrappers (timerPart top / bottom) ---------- */
    .royal-timer {
        position: relative;
        flex: none;
        width: 100%;
        max-width: var(--xq-board-w, 380px);
        margin: 0 auto;
    }
    .timer-caption {
        position: absolute;
        inset: 0;
        z-index: 3;
        display: none;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 0 10px;
        border-radius: 6px;
        background: rgba(var(--xq-shadow-rgb), .78);
        text-align: center;
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: var(--xq-highlight);
    }
    .timer-caption.show { display: flex; }

    @keyframes ptGlow  { 50% { box-shadow: 0 0 0 1px rgba(var(--xq-shadow-rgb), .6) inset, 0 0 20px 3px rgba(var(--xq-glow-rgb), .45); } }
    @keyframes ptPulse { 0%, 100% { transform: scale(1); opacity: 1; } 50% { transform: scale(1.5); opacity: .6; } }
    @keyframes ptThrob { from { transform: scale(1); } to { transform: scale(1.05); } }

    /* ---------- Mobile: seats are 54px bars. Seal + plank in the timer column, with the
       2-minute move countdown (bar + m:ss) tucked right under the plank, so it stays visible ---------- */
    @media (max-width: 767.98px) {
        .zg-seat {
            grid-template-columns: auto minmax(0, 1fr) auto auto;
            grid-template-areas: "avatar meta timer actions";
        }
        .zg-seat .ptimer {
            --pt-seal: 30px;
            --pt-plank-h: 22px;
            --pt-overlap: 12px;
            grid-area: timer;
            grid-template-areas: "seal clock" "seal move";
            row-gap: 2px;
            width: auto;
            min-width: 92px;
            max-width: none;
        }
        .zg-seat .ptimer .clock { font-size: .8rem; padding-right: 7px; }
        .zg-seat .pt-move { gap: 4px; padding: 0 0 0 4px; }
        .zg-seat .pt-bar { height: 4px; min-width: 18px; }
        .zg-seat .ptimer .move-clock { font-size: .6rem; min-width: 2.6ch; }
        .zg-seat .pt-turn { top: -3px; }
    }
    /* Very narrow phones: drop the seal's border/size a little, keep clock + move countdown */
    @media (max-width: 400px) {
        .zg-seat .ptimer { --pt-seal: 26px; --pt-overlap: 10px; min-width: 84px; }
        .zg-seat .ptimer .clock { letter-spacing: 0; padding-right: 5px; font-size: .75rem; }
    }
    /* Very short screens (landscape phones): keep the countdown, tighten the plank */
    @media (max-height: 480px) and (orientation: landscape) {
        .ptimer { --pt-seal: 28px; --pt-plank-h: 22px; row-gap: 2px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .ptimer, .ptimer * { animation: none !important; transition: none !important; }
    }
</style>
@endonce

@once
<script>
(function () {
    'use strict';

    const ROOM_CODE = @json($roomCode ?? '');
    const SPECTATOR = @json(($role ?? '') === 'watch');   // spectators only watch the clocks
    const API_BASE  = @json(url('/api'));
    const CSRF      = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const MOVE_TIME_LIMIT = 120;
    const LOW_TIME = 60;        // total time: clock turns warning colour
    const CRITICAL_TIME = 10;   // total or move time: alarm + tenths of a second

    const ui = { red: {}, black: {} };
    let timerCaption = null;
    let time = { red: 600, black: 600 };
    let serverMoveElapsed = 0, activePlayer = null, isGameOver = false;
    let tickInterval = null, localLastUpdate = Date.now();
    let playersOnline = 0;
    window.hasMatchStarted = false;

    const apiReq = async (endpoint, methodOrBody = 'GET', bodyData = null) => {
        let method = 'GET', body = null;
        if (typeof methodOrBody === 'string') {
            method = methodOrBody.toUpperCase();
            body = bodyData;
        } else if (typeof methodOrBody === 'object' && methodOrBody !== null) {
            method = 'POST';
            body = methodOrBody;
        }
        try {
            const options = {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            };
            if (body && method !== 'GET') options.body = JSON.stringify(body);
            const res = await fetch(`${API_BASE}/${endpoint}`, options);
            if (!res.ok) throw new Error(`API Error: ${res.status}`);
            return await res.json();
        } catch (err) {
            console.error(err);
        }
    };

    const pad2 = (n) => n.toString().padStart(2, '0');
    const formatTime = (s) => `${Math.floor(s / 60)}:${pad2(Math.floor(s) % 60)}`;
    // Under 10 s the active clock shows tenths (0:09.4).
    const formatClock = (s, withTenths) => {
        if (withTenths && s < CRITICAL_TIME) {
            const t = Math.max(0, Math.floor(s * 10) / 10);
            return `0:${pad2(Math.floor(t))}.${Math.floor((t * 10) % 10)}`;
        }
        return formatTime(Math.ceil(s));
    };
    const stopAll = () => clearInterval(tickInterval);
    const startAll = () => { stopAll(); localLastUpdate = Date.now(); tickInterval = setInterval(updateUI, 100); };

    const setWaiting = (waiting) => {
        ['red', 'black'].forEach(side => ui[side].box.classList.toggle('paused-offline', waiting));
        if (timerCaption) timerCaption.classList.toggle('show', waiting);
    };

    function updateUI() {
        if (isGameOver) return;

        const elapsed = activePlayer ? (Date.now() - localLastUpdate) / 1000 : 0;
        const current = { red: time.red, black: time.black };
        const moveTime = { red: MOVE_TIME_LIMIT, black: MOVE_TIME_LIMIT };

        if (activePlayer) {
            current[activePlayer] = Math.max(0, current[activePlayer] - elapsed);
            moveTime[activePlayer] = Math.max(0, MOVE_TIME_LIMIT - (serverMoveElapsed + elapsed));
            if (moveTime[activePlayer] <= 0) current[activePlayer] = 0;
        }

        ['red', 'black'].forEach(side => {
            const isActive = activePlayer === side;
            const box = ui[side].box;
            const movePct = Math.max(0, Math.min(1, moveTime[side] / MOVE_TIME_LIMIT));

            ui[side].clock.textContent = formatClock(current[side], isActive);
            ui[side].moveClock.textContent = formatTime(Math.ceil(moveTime[side]));
            ui[side].moveBar.style.transform = `scaleX(${movePct})`;

            box.classList.toggle('active', isActive);
            box.classList.toggle('low', current[side] <= LOW_TIME);
            box.classList.toggle('critical', isActive && (current[side] <= CRITICAL_TIME || moveTime[side] <= CRITICAL_TIME));
            box.dataset.level = !isActive ? 'ok'
                : (moveTime[side] <= CRITICAL_TIME || movePct < 0.25) ? 'danger'
                : (movePct < 0.5 ? 'warn' : 'ok');
        });

        if (current.red <= 0 || current.black <= 0) {
            isGameOver = true;
            stopAll();
            activePlayer = null;
            ['red', 'black'].forEach(side => {
                const b = ui[side].box;
                b.classList.remove('active', 'critical');
                b.classList.add('finished');
                b.classList.toggle('expired', current[side] <= 0);
            });

            if (!SPECTATOR && typeof updateResult === 'function') {
                const result = current.red <= 0 && current.black <= 0 ? '0' : (current.red <= 0 ? '-1' : '1');
                updateResult(ROOM_CODE, result);
            }
        }
    }

    // Game ended for any other reason (checkmate, draw, resign): stop the clocks where they are.
    window.freezeTimer = () => {
        if (isGameOver || !ui.red.box) return;
        updateUI();
        isGameOver = true;
        stopAll();
        activePlayer = null;
        ['red', 'black'].forEach(side => {
            ui[side].box.classList.remove('active', 'critical');
            ui[side].box.classList.add('finished');
        });
        if (timerCaption) timerCaption.classList.remove('show');
    };

    const syncTimerState = (serverData) => {
        if (isGameOver || !serverData) return;

        const sPlayer = serverData.active_player;
        let newActivePlayer = null;

        if (!sPlayer || sPlayer === 'waiting') {
            window.hasMatchStarted = false;
        } else {
            newActivePlayer = sPlayer.startsWith('paused:') ? sPlayer.split(':')[1] : sPlayer;
            window.hasMatchStarted = true;
            setWaiting(false);
        }

        const newRed = parseFloat(serverData.red_time);
        const newBlack = parseFloat(serverData.black_time);

        if (activePlayer !== newActivePlayer || Math.abs(time.red - newRed) > 1.5 || Math.abs(time.black - newBlack) > 1.5) {
            time.red = newRed;
            time.black = newBlack;
            serverMoveElapsed = parseFloat(serverData.move_elapsed || 0);
        }

        activePlayer = newActivePlayer;
        localLastUpdate = Date.now();

        updateUI();

        if (activePlayer) startAll();
        else stopAll();
    };

    const handlePresenceChange = () => {
        if (SPECTATOR) return;
        if (!window.hasMatchStarted && playersOnline >= 2) {
            window.hasMatchStarted = true;
            setWaiting(false);
            apiReq(`startMatch/${ROOM_CODE}`, 'POST').then(() => {
                apiReq(`getTime/${ROOM_CODE}`).then(syncTimerState);
            });
        }
        if (!window.hasMatchStarted && playersOnline < 2) setWaiting(true);
    };

    const checkRoomReadiness = async () => {
        if (SPECTATOR || window.hasMatchStarted) return;
        try {
            const res = await apiReq('getRoomIds', { 'ma-phong': ROOM_CODE });
            const hasHost = res && (res.host_id || res.host_session);
            const hasGuest = res && (res.guest_id || res.guest_session);
            if (hasHost && hasGuest) {
                window.hasMatchStarted = true;
                setWaiting(false);
                await apiReq(`startMatch/${ROOM_CODE}`, 'POST');
                apiReq(`getTime/${ROOM_CODE}`).then(syncTimerState);
            }
        } catch (e) {
            console.warn('Error checking room readiness:', e);
        }
    };

    // Called when the viewer has just moved (currentPlayer = the side that moved).
    window.switchTurn = async (rc, currentPlayer) => {
        if (SPECTATOR || isGameOver) return;
        const elapsed = (Date.now() - localLastUpdate) / 1000;

        if (time[currentPlayer]) {
            time[currentPlayer] = Math.max(0, time[currentPlayer] - elapsed);
            if (serverMoveElapsed + elapsed >= MOVE_TIME_LIMIT) time[currentPlayer] = 0;
        }

        activePlayer = currentPlayer === 'red' ? 'black' : 'red';
        serverMoveElapsed = 0;
        localLastUpdate = Date.now();

        updateUI();
        startAll();

        apiReq(`switchTurn/${rc}`, { current_player: currentPlayer }).then(serverData => {
            if (serverData) syncTimerState(serverData);
        });
    };

    // The room page toggles .is-turn on the seats after every position change (updateTurnBanner):
    //   viewer's seat -> opponent's seat : the viewer just moved   => switchTurn
    //   any seat      -> nobody          : game over (mate/draw/resign) => freeze the clocks
    function trackTurns() {
        const seats = document.querySelectorAll('.zg-seat[data-seat]');
        if (!seats.length) return;
        const mine = document.querySelector('.zg-seat[data-me="1"]');
        const mySide = mine ? mine.getAttribute('data-seat') : null;
        const sideToMove = () => {
            const s = document.querySelector('.zg-seat.is-turn');
            return s ? s.getAttribute('data-seat') : null;
        };
        let last = sideToMove();
        const observer = new MutationObserver(() => {
            const now = sideToMove();
            if (now === last) return;
            const prev = last;
            last = now;
            if (isGameOver) return;
            if (!now) { if (prev) window.freezeTimer(); return; }
            if (prev && prev === mySide && now !== mySide) window.switchTurn(ROOM_CODE, prev);
        });
        seats.forEach(s => observer.observe(s, { attributes: true, attributeFilter: ['class'] }));
    }

    function init() {
        ['red', 'black'].forEach(side => {
            ui[side] = {
                box: document.getElementById(`${side}-box`),
                clock: document.getElementById(`${side}-clock`),
                moveClock: document.getElementById(`${side}-move-clock`),
                moveBar: document.getElementById(`${side}-move-bar`)
            };
        });
        if (!ui.red.box || !ui.black.box || !ROOM_CODE) return;
        timerCaption = document.getElementById('timer-caption');

        if (!window.hasMatchStarted) setWaiting(true);
        trackTurns();

        if (typeof window.Echo === 'undefined' && typeof Echo !== 'undefined') {
            window.Echo = new Echo({
                broadcaster: 'pusher',
                key: @json(config('broadcasting.connections.pusher.key')),
                cluster: @json(config('broadcasting.connections.pusher.options.cluster', 'ap1')),
                forceTLS: true,
                authEndpoint: '/custom/broadcasting/auth',
                auth: { headers: { 'X-CSRF-Token': @json(csrf_token()) } }
            });
        }

        if (window.Echo) {
            // Players are counted through presence; spectators must not be (they would fake an opponent).
            if (!SPECTATOR) {
                window.Echo.join(`room.${ROOM_CODE}`)
                    .here(users => { playersOnline = users.length; handlePresenceChange(); })
                    .joining(() => { playersOnline++; handlePresenceChange(); })
                    .leaving(() => { playersOnline = Math.max(0, playersOnline - 1); handlePresenceChange(); });
            }

            let syncTimeout = null;
            window.Echo.channel(`room.${ROOM_CODE}`)
                .listen('.room.updated', (e) => {
                    if (!e.room) return;
                    checkRoomReadiness();
                    clearTimeout(syncTimeout);
                    syncTimeout = setTimeout(() => {
                        apiReq(`getTime/${ROOM_CODE}`).then(syncTimerState);
                    }, 200);
                });
        }

        apiReq(`getTime/${ROOM_CODE}`).then(syncTimerState);

        const fallback = setInterval(() => {
            if (window.hasMatchStarted || SPECTATOR) clearInterval(fallback);
            else checkRoomReadiness();
        }, 3000);
        checkRoomReadiness();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
</script>
@endonce
