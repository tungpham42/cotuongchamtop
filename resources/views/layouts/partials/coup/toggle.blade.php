{{--
    "Đấu Cờ úp" mode banner: rooms created (and matches searched for, challenges sent)
    while it is on are Cờ úp rooms.
    Room-creating scripts read window.xqHiddenPieces(). The choice is remembered per browser.

    Design: a lacquered banner with a fan of face-down pieces, a gold title and a light running
    round its border. The switch knob is a xiangqi piece: off = face-up (帥),
    on = it flips face-down (?) with a glowing aura. Every colour comes from the --xq-* tokens
    that criticalCSS sets per data-board-theme / data-pieces-theme (the accent follows the
    piece set), so it re-skins itself automatically when the player switches themes.
--}}
<style>
    .xq-coup {
        --coup-accent: var(--xq-accent, #ffc861);
        --coup-accent-rgb: var(--xq-accent-rgb, 255, 200, 97);
        --coup-hi: var(--xq-accent-hi, #ffd98a);
        --coup-lo: var(--xq-accent-lo, #f0a93e);
        --coup-lo-rgb: var(--xq-accent-lo-rgb, 240, 169, 62);
        --coup-surface-rgb: var(--xq-surface-rgb, 46, 26, 19);
        --coup-hi-surface-rgb: var(--xq-surface-hi-rgb, 62, 34, 25);
        --coup-deep-rgb: var(--xq-surface-deep-rgb, 31, 17, 12);
        --coup-shadow-rgb: var(--xq-shadow-rgb, 18, 7, 4);
        --coup-primary: var(--xq-primary, #a8402c);
        --coup-primary-lt: var(--xq-primary-light, #ee7a5f);
        --coup-cream: var(--xq-cream, #fff6e4);
        --coup-paper: var(--xq-paper, #f7e7c6);

        position: relative;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-sizing: border-box;
        width: 100%;
        max-width: 34rem;
        margin: 0 auto;
        padding: .8rem 1.1rem;
        border-radius: 1.25rem;
        cursor: pointer;
        user-select: none;
        text-align: left;
        isolation: isolate;
        overflow: hidden;
        color: var(--coup-cream);
        background:
            radial-gradient(120% 140% at 0% 50%, rgba(var(--coup-accent-rgb), .22), transparent 55%),
            linear-gradient(145deg,
                rgba(var(--coup-hi-surface-rgb), .98),
                rgba(var(--coup-deep-rgb), .99));
        box-shadow:
            0 10px 28px rgba(var(--coup-shadow-rgb), .5),
            0 0 18px rgba(var(--coup-accent-rgb), .35);
        transition: transform .2s ease, box-shadow .35s ease;
        -webkit-tap-highlight-color: transparent;
    }
    .xq-coup:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 32px rgba(var(--coup-shadow-rgb), .55), 0 0 28px rgba(var(--coup-accent-rgb), .6);
    }
    .xq-coup:active { transform: translateY(0) scale(.99); }

    /* light running round the border (a plain gold border where @property is unsupported) */
    @property --coup-angle {
        syntax: "<angle>";
        initial-value: 0deg;
        inherits: false;
    }
    .xq-coup::after {
        content: "";
        position: absolute;
        inset: 0;
        padding: 2px;
        border-radius: inherit;
        background: conic-gradient(from var(--coup-angle),
            rgba(var(--coup-accent-rgb), .45) 0 55%,
            var(--coup-hi) 70%, #fff 75%, var(--coup-primary-lt) 82%,
            rgba(var(--coup-accent-rgb), .45) 92%);
        -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        pointer-events: none;
        animation: xq-coup-orbit 3.5s linear infinite;
    }
    @keyframes xq-coup-orbit { to { --coup-angle: 360deg; } }

    /* periodic light sweep */
    .xq-coup::before {
        content: "";
        position: absolute;
        inset: 0 auto 0 -50%;
        width: 35%;
        z-index: -1;
        background: linear-gradient(105deg, transparent, rgba(255, 255, 255, .18), transparent);
        transform: skewX(-20deg);
        animation: xq-coup-sweep 4.5s ease-in-out infinite;
    }
    @keyframes xq-coup-sweep {
        0%, 55% { left: -50%; }
        100%    { left: 140%; }
    }

    /* fan of face-down pieces */
    .xq-coup__fan {
        position: relative;
        flex: 0 0 auto;
        width: 4.2rem;
        height: 3rem;
    }
    .xq-coup__chip {
        position: absolute;
        top: .4rem;
        left: 1rem;
        width: 2.2rem;
        height: 2.2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 1.15rem;
        font-weight: 900;
        line-height: 1;
        color: var(--coup-hi);
        background: linear-gradient(145deg, var(--coup-primary-lt), var(--coup-primary) 70%);
        box-shadow:
            inset 0 0 0 2px rgba(var(--coup-accent-rgb), .95),
            inset 0 0 0 3.5px rgba(0, 0, 0, .35),
            0 3px 7px rgba(0, 0, 0, .55);
        transition: transform .35s cubic-bezier(.34, 1.56, .64, 1);
    }
    .xq-coup__chip:nth-child(1) { transform: translate(-1rem, .2rem) rotate(-16deg); }
    .xq-coup__chip:nth-child(2) { transform: translate(1rem, .2rem) rotate(16deg); }
    .xq-coup__chip:nth-child(3) { transform: translateY(-.2rem); animation: xq-coup-chip 4s ease-in-out infinite; }
    .xq-coup:hover .xq-coup__chip:nth-child(1) { transform: translate(-1.15rem, .1rem) rotate(-24deg); }
    .xq-coup:hover .xq-coup__chip:nth-child(2) { transform: translate(1.15rem, .1rem) rotate(24deg); }
    @keyframes xq-coup-chip {
        0%, 70%, 100% { rotate: y 0deg; }
        85%           { rotate: y 180deg; }
    }

    /* title + what the switch affects */
    .xq-coup__text {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-width: 0;
    }

    /* visually hidden real checkbox (stays focusable + screen-reader friendly) */
    .xq-coup__input {
        position: absolute;
        opacity: 0;
        width: 1px;
        height: 1px;
        margin: 0;
        pointer-events: none;
    }

    /* ---- track ---- */
    .xq-coup__track {
        order: 1;
        position: relative;
        flex: 0 0 auto;
        width: 4.1rem;
        height: 2.1rem;
        border-radius: 999px;
        background: linear-gradient(180deg, rgba(var(--coup-shadow-rgb), .9), rgba(var(--coup-surface-rgb), .95));
        border: 1px solid rgba(var(--coup-accent-rgb), .3);
        box-shadow: inset 0 3px 7px rgba(0, 0, 0, .65), inset 0 -1px 0 rgba(255, 255, 255, .08);
        transition: background .4s ease, border-color .4s ease, box-shadow .4s ease;
    }
    /* faint board-line texture inside the track */
    .xq-coup__track::before {
        content: "";
        position: absolute;
        inset: 3px 1.3rem 3px 1.3rem;
        border-radius: 999px;
        background: repeating-linear-gradient(90deg,
            rgba(var(--coup-accent-rgb), .22) 0 1px, transparent 1px 7px);
        opacity: .7;
        transition: opacity .3s ease;
    }

    /* ---- knob = xiangqi piece that flips ---- */
    .xq-coup__knob {
        position: absolute;
        top: 50%;
        left: 3px;
        width: 1.75rem;
        height: 1.75rem;
        margin-top: -.875rem;
        perspective: 400px;
        /* on the knob, not the disc: a filter flattens preserve-3d and would show 帥 mirrored when on */
        filter: var(--xq-piece-filter, drop-shadow(0 2px 3px rgba(0, 0, 0, .55)));
        transition: transform .5s cubic-bezier(.34, 1.56, .64, 1);
    }
    .xq-coup__disc {
        position: absolute;
        inset: 0;
        transform-style: preserve-3d;
        transition: transform .6s cubic-bezier(.34, 1.4, .64, 1);
    }
    .xq-coup__face {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
        font-weight: 900;
        line-height: 1;
    }
    /* face-up: lacquered piece with its glyph */
    .xq-coup__face--up {
        font: 900 1.05rem/1 "Noto Serif SC", "Noto Serif JP", "Songti SC", "SimSun", serif;
        color: var(--coup-primary);
        background:
            radial-gradient(circle at 32% 28%, #fff 0, var(--coup-cream) 28%, var(--coup-paper) 70%, rgba(var(--coup-lo-rgb), .9) 100%);
        box-shadow:
            inset 0 0 0 2px rgba(var(--coup-lo-rgb), .8),
            inset 0 0 0 3.5px rgba(var(--xq-ink-rgb, 58, 31, 20), .25),
            inset 0 -2px 4px rgba(0, 0, 0, .25);
        text-shadow: 0 1px 0 rgba(255, 255, 255, .6);
    }
    /* face-down: dark back with a gold ring and a "?" */
    .xq-coup__face--down {
        transform: rotateY(180deg);
        font-size: 1.05rem;
        color: var(--coup-hi);
        background:
            radial-gradient(circle at 32% 28%, rgba(var(--coup-accent-rgb), .35), transparent 55%),
            linear-gradient(145deg, var(--coup-primary-lt), var(--coup-primary) 70%);
        box-shadow:
            inset 0 0 0 2px rgba(var(--coup-accent-rgb), .95),
            inset 0 0 0 3.5px rgba(0, 0, 0, .35),
            0 0 10px rgba(var(--coup-accent-rgb), .55);
        text-shadow: 0 0 6px rgba(var(--coup-accent-rgb), .9), 0 1px 1px rgba(0, 0, 0, .6);
    }

    /* ---- label ---- */
    .xq-coup__label {
        font-size: 1.45rem;
        font-weight: 900;
        line-height: 1.25;
        letter-spacing: .02em;
        color: var(--coup-hi);
        text-shadow: 0 1px 2px rgba(0, 0, 0, .6);
        transition: text-shadow .3s ease;
    }
    .xq-coup__hint {
        font-size: .82rem;
        font-weight: 500;
        line-height: 1.35;
        color: var(--coup-cream);
        opacity: .85;
    }

    /* ---- ON state ---- */
    .xq-coup__input:checked ~ .xq-coup__track {
        background: linear-gradient(90deg, var(--coup-primary), var(--coup-primary-lt));
        border-color: var(--coup-accent);
        box-shadow:
            inset 0 3px 7px rgba(0, 0, 0, .45),
            0 0 14px rgba(var(--coup-accent-rgb), .55);
    }
    .xq-coup__input:checked ~ .xq-coup__track::before { opacity: 0; }
    .xq-coup__input:checked ~ .xq-coup__track .xq-coup__knob { transform: translateX(2rem); }
    .xq-coup__input:checked ~ .xq-coup__track .xq-coup__disc { transform: rotateY(180deg); }
    .xq-coup__input:checked ~ .xq-coup__text .xq-coup__label {
        text-shadow: 0 0 14px rgba(var(--coup-accent-rgb), .85), 0 1px 2px rgba(0, 0, 0, .6);
    }
    .xq-coup:has(.xq-coup__input:checked) { animation: xq-coup-pulse 2.4s ease-in-out infinite; }
    @keyframes xq-coup-pulse {
        0%, 100% {
            box-shadow: 0 10px 28px rgba(var(--coup-shadow-rgb), .5), 0 0 22px rgba(var(--coup-accent-rgb), .55),
                        0 0 0 0 rgba(var(--coup-accent-rgb), .5);
        }
        50% {
            box-shadow: 0 10px 28px rgba(var(--coup-shadow-rgb), .5), 0 0 34px rgba(var(--coup-accent-rgb), .8),
                        0 0 0 8px rgba(var(--coup-accent-rgb), 0);
        }
    }

    /* keyboard focus */
    .xq-coup__input:focus-visible ~ .xq-coup__track {
        outline: 2px solid var(--coup-hi);
        outline-offset: 3px;
    }

    @media (max-width: 480px) {
        .xq-coup { gap: .6rem; padding: .7rem .8rem; }
        .xq-coup__fan { display: none; }
        .xq-coup__label { font-size: 1.25rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .xq-coup, .xq-coup *, .xq-coup::before, .xq-coup::after { transition-duration: .01s !important; animation: none !important; }
    }
</style>

<label class="xq-coup xq-coup-toggle" for="xq-coup-switch">
    <input type="checkbox" class="xq-coup__input" id="xq-coup-switch" role="switch"
           aria-labelledby="xq-coup-title" aria-describedby="xq-coup-hint">
    <span class="xq-coup__track" aria-hidden="true">
        <span class="xq-coup__knob">
            <span class="xq-coup__disc">
                <span class="xq-coup__face xq-coup__face--up">帥</span>
                <span class="xq-coup__face xq-coup__face--down">?</span>
            </span>
        </span>
    </span>
    <span class="xq-coup__fan" aria-hidden="true">
        <span class="xq-coup__chip">?</span>
        <span class="xq-coup__chip">?</span>
        <span class="xq-coup__chip">?</span>
    </span>
    <span class="xq-coup__text">
        <span class="xq-coup__label" id="xq-coup-title">{{ __('Đấu Cờ úp') }}</span>
        <span class="xq-coup__hint" id="xq-coup-hint">{{ __('Bật để tìm trận, tạo phòng và thách đấu theo luật Cờ úp') }}</span>
    </span>
</label>

<script>
    (function () {
        var box = document.getElementById('xq-coup-switch');
        try { box.checked = localStorage.getItem('xq.hiddenPieces') === '1'; } catch (e) { /* not remembered */ }
        box.addEventListener('change', function () {
            try { localStorage.setItem('xq.hiddenPieces', box.checked ? '1' : '0'); } catch (e) { /* not remembered */ }
        });
        window.xqHiddenPieces = function () { return box.checked ? 1 : 0; };
    })();
</script>
