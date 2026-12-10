@extends('layouts.coup')

{{--
    Cờ úp (揭棋 / Jieqi) — "mysterious" xiangqi.
    Every piece except the generals starts face-down, shuffled; a face-down piece moves like the
    piece that normally starts on its square and turns over on its first move.
    Rules engine, bot and board mask: public/js/coup.js

    Theming: every colour below comes from the --xq-* tokens, so the page follows
    html[data-board-theme] (palette: surface / primary / wood) and
    html[data-pieces-theme] (accent: --xq-accent*, see criticalCSS section 2b).
    No colour is hard-coded except as a var() fallback.
--}}

@section('og_image', asset('img/co-up.jpg'))

@section('aboveBoard')
    <section class="coup-hero" aria-labelledby="coup-title">
        <span class="coup-seal" aria-hidden="true">揭棋</span>

        {{-- Three cards that flip in turn, showing the current piece set --}}
        <div class="coup-deck" aria-hidden="true">
            @foreach (['rN', 'bC', 'rR'] as $i => $code)
                <span class="coup-card coup-card-{{ $i + 1 }}">
                    <span class="coup-card-inner">
                        <span class="coup-card-face coup-card-back"><b>?</b></span>
                        <span class="coup-card-face coup-card-front"><img data-coup-piece="{{ $code }}" alt="" width="56" height="56"></span>
                    </span>
                </span>
            @endforeach
        </div>

        <span class="coup-kicker">揭棋 · JIEQI</span>
        <h2 class="coup-title" id="coup-title">{{ __('Cờ úp') }}</h2>
        <p class="coup-lede mx-auto">{{ __('Mọi quân trừ Tướng đều úp và xáo ngẫu nhiên. Đi quân nào, lật quân đó.') }}</p>

        <ul class="coup-facts list-unstyled">
            <li><i class="fad fa-eye-slash"></i> {{ __('Mỗi bên 15 quân úp') }}</li>
            <li><i class="fad fa-bolt"></i> {{ __('Đi là lật') }}</li>
            <li><i class="fad fa-dice"></i> {{ __('Mỗi ván một thế trận') }}</li>
        </ul>

        <div class="coup-status-wrap">
            <span class="coup-status" id="game-status" aria-live="polite"></span>
            <small class="coup-reveal-note" id="coup-reveal-note" aria-live="polite"></small>
        </div>
    </section>
@endsection

@section('rightSide')
    <div class="coup-panel mx-auto">
        <div class="coup-modes" role="group" aria-label="{{ __('Cờ úp') }}">
            <button type="button" class="coup-mode" id="coup-mode-bot" data-mode="bot">
                <i class="fad fa-desktop"></i> {{ __('Đấu với máy') }}
            </button>
            <button type="button" class="coup-mode" id="coup-mode-pvp" data-mode="pvp">
                <i class="fad fa-user-friends"></i> {{ __('Hai người') }}
            </button>
        </div>

        <div class="coup-ledger">
            @foreach (['b' => __('Đen'), 'r' => __('Đỏ')] as $side => $sideName)
                <section class="coup-side coup-side-{{ $side }}" aria-label="{{ $sideName }}">
                    <h6 class="coup-side-name"><span class="coup-dot" aria-hidden="true"></span>{{ $sideName }}</h6>
                    <div class="coup-row">
                        <span class="coup-row-label">{{ __('Quân còn úp') }}</span>
                        <div class="coup-chips" id="coup-pool-{{ $side }}"></div>
                    </div>
                    <div class="coup-row">
                        <span class="coup-row-label">{{ __('Quân bị ăn') }}</span>
                        <div class="coup-chips" id="coup-lost-{{ $side }}"></div>
                    </div>
                </section>
            @endforeach
        </div>

        <p class="w-100 text-center mx-0 mb-0 mt-2">
            <span class="coup-over rounded d-none" id="game-over"><i class="fad fa-flag-checkered"></i> {{ __('Hết trận') }}</span>
        </p>

        <div class="coup-tools text-center my-2">
            <a id="coup-switch" class="coup-act coup-act-main" role="button"><i class="fad fa-sync"></i> {{ __('Đổi bên') }}</a>
            @include('common.volumeBtn')
        </div>
    </div>
@endsection

@section('belowContent')
    <div class="col-12">
        <div class="coup-actions" role="group">
            <a id="coup-resign" class="coup-act coup-act-danger" role="button"><i class="fad fa-flag"></i> {{ __('Bỏ cuộc') }}</a>
            <a id="coup-undo" class="coup-act" role="button"><i class="fad fa-undo-alt"></i> {{ __('Đi lại') }}</a>
            <a id="coup-new" class="coup-act coup-act-main" role="button"><i class="fad fa-random"></i> {{ __('Ván mới') }}</a>
        </div>
    </div>

    <div class="col-12">
        <section class="coup-rules mx-auto my-4" aria-labelledby="coup-rules-title">
            <h3 class="coup-rules-title" id="coup-rules-title"><span aria-hidden="true">揭</span> {{ __('Luật Cờ úp') }}</h3>
            <ol class="coup-steps">
                <li>{{ __('Tướng hai bên đứng ngửa trong cung. 15 quân còn lại của mỗi bên được xáo ngẫu nhiên rồi úp vào 15 vị trí ban đầu.') }}</li>
                <li>{{ __('Quân úp đi theo quân vốn đứng ở vị trí đó: quân úp ở vị trí Pháo đi như Pháo, ở vị trí Mã đi như Mã.') }}</li>
                <li>{{ __('Quân được lật ngửa ngay khi đi nước đầu tiên, từ đó đi theo đúng quân thật của nó.') }}</li>
                <li>{{ __('Sĩ và Tượng đã lật được ra khỏi cung và qua sông; Tượng vẫn bị cản mắt.') }}</li>
                <li>{{ __('Quân úp bị ăn sẽ được lật ra và ghi vào bảng quân bị ăn.') }}</li>
                <li>{{ __('Bị chiếu bí hoặc hết nước đi là thua. 60 nước liên tiếp không ăn quân, không lật quân thì hòa.') }}</li>
            </ol>
        </section>
    </div>

    <style>
        /* The generic captured trays count pieces from the visible board, which a face-down
           piece would mislead. The ledger on the right replaces them on this page. */
        .xq-captured { display: none !important; }

        body.coup {
            /* Local aliases so the whole page re-tints from the two theme attributes */
            --coup-accent: var(--xq-accent, #ffc861);
            --coup-accent-rgb: var(--xq-accent-rgb, 255, 200, 97);
            --coup-accent-hi: var(--xq-accent-hi, #ffd98a);
            --coup-accent-lo: var(--xq-accent-lo, #f0a93e);
            --coup-red: var(--xq-primary-light, #ee7a5f);
            --coup-red-rgb: var(--xq-primary-rgb, 168, 64, 44);
            --coup-ink: var(--xq-ink, #3a1f14);
            --coup-cream: var(--xq-cream, #fff6e4);
            --coup-cream-rgb: var(--xq-cream-rgb, 255, 246, 228);
            --coup-surface-rgb: var(--xq-surface-rgb, 46, 26, 19);
            --coup-surface-hi-rgb: var(--xq-surface-hi-rgb, 62, 34, 25);
            --coup-deep-rgb: var(--xq-surface-deep-rgb, 31, 17, 12);
            --coup-shadow-rgb: var(--xq-shadow-rgb, 18, 7, 4);
        }

        /* ---------- Hero ---------- */
        .coup-hero {
            position: relative; isolation: isolate; overflow: hidden;
            max-width: 880px; margin: .35rem auto 1rem; padding: 1.5rem 1.25rem 1.15rem;
            border-radius: 22px; text-align: center; color: var(--coup-cream);
            border: 1px solid rgba(var(--coup-accent-rgb), .6);
            box-shadow:
                0 18px 40px rgba(var(--coup-shadow-rgb), .55),
                0 0 34px rgba(var(--coup-accent-rgb), .16),
                inset 0 1px 0 rgba(var(--coup-cream-rgb), .22);
        }
        /* slow rotating light that travels round the frame */
        .coup-hero::before {
            content: ''; position: absolute; inset: -80%; z-index: -2;
            background: conic-gradient(from 0deg, transparent 0 62%, rgba(var(--coup-accent-rgb), .5) 82%, transparent 100%);
            animation: coupSpin 10s linear infinite;
        }
        .coup-hero::after {
            content: ''; position: absolute; inset: 2px; z-index: -1; border-radius: 20px;
            background:
                radial-gradient(110% 120% at 50% -25%, rgba(var(--coup-accent-rgb), .3), transparent 62%),
                radial-gradient(60% 80% at 100% 100%, rgba(var(--coup-red-rgb), .35), transparent 70%),
                linear-gradient(160deg, rgba(var(--coup-surface-hi-rgb), .97), rgba(var(--coup-deep-rgb), .98));
        }
        @keyframes coupSpin { to { transform: rotate(360deg); } }

        .coup-seal {
            position: absolute; right: -.05em; bottom: -.28em; z-index: -1;
            font: 900 9.5rem/1 "Noto Serif SC", "Songti SC", "STSong", Georgia, serif;
            color: rgba(var(--coup-accent-rgb), .09); pointer-events: none; user-select: none;
        }

        /* flipping cards */
        .coup-deck { display: flex; justify-content: center; gap: .85rem; margin-bottom: .7rem; perspective: 700px; }
        .coup-card { width: 56px; height: 66px; }
        .coup-card-inner {
            position: relative; display: block; width: 100%; height: 100%;
            transform-style: preserve-3d; animation: coupCardFlip 7s ease-in-out infinite;
        }
        .coup-card-2 .coup-card-inner { animation-delay: 1.1s; }
        .coup-card-3 .coup-card-inner { animation-delay: 2.2s; }
        .coup-card-1 { rotate: -7deg; translate: 0 4px; }
        .coup-card-3 { rotate: 7deg;  translate: 0 4px; }
        .coup-card-face {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            border-radius: 14px; backface-visibility: hidden; -webkit-backface-visibility: hidden;
            box-shadow: 0 8px 16px rgba(var(--coup-shadow-rgb), .55);
        }
        .coup-card-back {
            background:
                radial-gradient(circle at 30% 25%, rgba(var(--coup-cream-rgb), .45), transparent 45%),
                linear-gradient(145deg, var(--coup-accent-hi), var(--coup-accent) 55%, var(--coup-accent-lo));
            border: 2px solid rgba(var(--coup-deep-rgb), .55);
            outline: 2px solid rgba(var(--coup-accent-rgb), .55); outline-offset: -7px;
        }
        .coup-card-back b {
            font: 800 1.9rem/1 Georgia, "Times New Roman", serif; color: var(--coup-ink);
            text-shadow: 0 1px 0 rgba(var(--coup-cream-rgb), .6);
        }
        .coup-card-front {
            transform: rotateY(180deg);
            background: radial-gradient(circle at 50% 40%, rgba(var(--coup-cream-rgb), .95), rgba(var(--coup-cream-rgb), .75));
            border: 2px solid var(--coup-accent);
        }
        .coup-card-front img { width: 80%; height: 80%; filter: var(--xq-piece-filter, none); }
        @keyframes coupCardFlip {
            0%, 38%   { transform: rotateY(0deg); }
            50%, 88%  { transform: rotateY(180deg); }
            100%      { transform: rotateY(360deg); }
        }

        .coup-kicker {
            display: inline-block; padding: .12rem .8rem; margin-bottom: .2rem; border-radius: 999px;
            font-size: .72rem; font-weight: 800; letter-spacing: .28em;
            color: var(--coup-accent-hi); background: rgba(var(--coup-accent-rgb), .12);
            border: 1px solid rgba(var(--coup-accent-rgb), .4);
        }
        .coup-title {
            margin: .1rem 0 .35rem; font-weight: 800; letter-spacing: .02em;
            font-size: clamp(2.1rem, 6vw, 3.4rem); line-height: 1.05;
            background: linear-gradient(100deg, var(--coup-cream) 0%, var(--coup-accent-hi) 30%, var(--coup-accent) 55%, var(--coup-red) 100%);
            background-size: 200% auto; -webkit-background-clip: text; background-clip: text;
            -webkit-text-fill-color: transparent; color: transparent;
            filter: drop-shadow(0 2px 8px rgba(var(--coup-accent-rgb), .35));
            animation: coupShine 6s linear infinite;
        }
        @keyframes coupShine { to { background-position: 200% center; } }
        .coup-lede { max-width: 34em; margin-bottom: .8rem; font-size: 1rem; opacity: .9; }

        .coup-facts { display: flex; flex-wrap: wrap; justify-content: center; gap: .45rem; margin: 0 0 .9rem; padding: 0; }
        .coup-facts li {
            padding: .3rem .8rem; border-radius: 999px; font-size: .82rem; font-weight: 600;
            background: rgba(var(--coup-cream-rgb), .08);
            border: 1px solid rgba(var(--coup-accent-rgb), .35);
        }
        .coup-facts i { margin-right: .3rem; color: var(--coup-accent); }

        .coup-status-wrap { min-height: 3.1rem; }
        .coup-status {
            display: inline-flex; align-items: center; gap: .55rem; padding: .35rem 1.1rem;
            border-radius: 999px; font-weight: 700; font-size: 1rem;
            background: rgba(var(--coup-deep-rgb), .75);
            border: 1px solid rgba(var(--coup-accent-rgb), .5);
            box-shadow: inset 0 0 14px rgba(var(--coup-accent-rgb), .12);
        }
        .coup-status::before {
            content: ''; width: .8rem; height: .8rem; border-radius: 50%;
            background: var(--coup-accent); box-shadow: 0 0 0 2px rgba(var(--coup-cream-rgb), .5);
        }
        .coup-status.red::before   { background: var(--coup-red); box-shadow: 0 0 10px var(--coup-red), 0 0 0 2px rgba(var(--coup-cream-rgb), .6); animation: coupPulse 1.6s ease-in-out infinite; }
        .coup-status.black::before { background: #15100e; box-shadow: 0 0 0 2px var(--coup-accent), 0 0 10px rgba(var(--coup-accent-rgb), .6); animation: coupPulse 1.6s ease-in-out infinite; }
        @keyframes coupPulse { 50% { transform: scale(1.3); } }

        .coup-reveal-note { display: block; min-height: 1.4em; margin-top: .3rem; font-size: .9rem; color: var(--coup-accent-hi); }
        .coup-reveal-note img { width: 24px; height: 24px; vertical-align: -7px; margin: 0 3px; filter: var(--xq-piece-filter, none); }

        /* ---------- Board: face-down pieces ---------- */
        /* The artwork of the (still) back comes from CoUp.backImage() in coup.js; the halo
           here takes the board theme's effect colour. */
        #ban-co img.coup-hidden {
            filter: var(--xq-piece-filter, drop-shadow(0 2px 2px rgba(60, 34, 8, .35)))
                    drop-shadow(0 0 2px rgba(var(--xq-fx-glow-rgb, 255, 178, 70), .95))
                    drop-shadow(0 0 7px rgba(var(--xq-fx-glow-rgb, 255, 178, 70), .55));
        }
        #ban-co img.coup-flip { animation: coupFlip .7s cubic-bezier(.2, .9, .3, 1.15) both; }
        @keyframes coupFlip {
            0%   { rotate: y 90deg; scale: 1.3;  filter: drop-shadow(0 0 0 rgba(var(--xq-fx-glow-rgb, 255, 196, 64), 0)); }
            55%  { rotate: y 0deg;  scale: 1.18; filter: drop-shadow(0 0 14px rgba(var(--xq-fx-glow-rgb, 255, 196, 64), .95)); }
            100% { rotate: y 0deg;  scale: 1;    filter: drop-shadow(0 0 0 rgba(var(--xq-fx-glow-rgb, 255, 196, 64), 0)); }
        }

        /* ---------- Side panel ---------- */
        .coup-panel {
            max-width: 460px; padding: 1rem; border-radius: 18px; color: var(--coup-cream);
            background: linear-gradient(165deg, rgba(var(--coup-surface-hi-rgb), .9), rgba(var(--coup-deep-rgb), .92));
            border: 1px solid rgba(var(--coup-accent-rgb), .45);
            box-shadow: 0 14px 30px rgba(var(--coup-shadow-rgb), .5), inset 0 1px 0 rgba(var(--coup-cream-rgb), .15);
            -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px);
        }
        .coup-modes {
            display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-bottom: .9rem; padding: 4px;
            border-radius: 14px; background: rgba(var(--coup-shadow-rgb), .55);
            border: 1px solid rgba(var(--coup-accent-rgb), .25);
        }
        .coup-mode {
            padding: .55rem .5rem; border: 0; border-radius: 10px; cursor: pointer;
            font-weight: 700; font-size: .9rem; color: var(--coup-cream); background: transparent;
            transition: background .25s, color .25s, box-shadow .25s, transform .15s;
        }
        .coup-mode:hover { background: rgba(var(--coup-accent-rgb), .15); }
        .coup-mode:active { transform: scale(.97); }
        .coup-mode.active {
            color: var(--coup-ink);
            background: linear-gradient(145deg, var(--coup-accent-hi), var(--coup-accent) 55%, var(--coup-accent-lo));
            box-shadow: 0 4px 14px rgba(var(--coup-accent-rgb), .45), inset 0 1px 0 rgba(var(--coup-cream-rgb), .6);
        }

        .coup-ledger { display: grid; gap: .65rem; }
        .coup-side {
            padding: .6rem .8rem; border-radius: 12px;
            background: rgba(var(--coup-shadow-rgb), .4);
            border: 1px solid rgba(var(--coup-cream-rgb), .1); border-left-width: 4px;
        }
        .coup-side-r { border-left-color: var(--coup-red); }
        .coup-side-b { border-left-color: var(--coup-cream); }
        .coup-side-name { display: flex; align-items: center; gap: .45rem; margin: 0 0 .4rem; font-weight: 800; letter-spacing: .04em; }
        .coup-dot { width: .75rem; height: .75rem; border-radius: 50%; }
        .coup-side-r .coup-dot { background: var(--coup-red); box-shadow: 0 0 8px var(--coup-red); }
        .coup-side-b .coup-dot { background: #15100e; box-shadow: 0 0 0 2px var(--coup-cream); }
        .coup-side-r .coup-side-name { color: var(--coup-red); }
        .coup-row { display: flex; align-items: center; gap: .5rem; min-height: 38px; }
        .coup-row + .coup-row { margin-top: .25rem; }
        .coup-row-label { flex: 0 0 7.5em; font-size: .8rem; opacity: .75; }
        .coup-chips { display: flex; flex-wrap: wrap; gap: .35rem; }
        .coup-chip {
            position: relative; display: inline-block; width: 36px; height: 36px; border-radius: 50%;
            background: radial-gradient(circle at 50% 40%, rgba(var(--coup-cream-rgb), .22), rgba(var(--coup-cream-rgb), .05));
            transition: transform .2s;
        }
        .coup-chip:hover { transform: translateY(-2px) scale(1.08); }
        .coup-chip img { width: 36px; height: 36px; filter: var(--xq-piece-filter, none); }
        .coup-chip b {
            position: absolute; right: -4px; bottom: -3px; min-width: 17px; height: 17px; padding: 0 4px;
            border-radius: 9px; font-size: 10px; line-height: 17px; text-align: center;
            background: var(--coup-accent); color: var(--coup-ink); box-shadow: 0 1px 3px rgba(0, 0, 0, .5);
        }
        .coup-chip.was-hidden::before {
            content: '?'; position: absolute; left: -3px; top: -4px; z-index: 1;
            width: 15px; height: 15px; border-radius: 50%;
            background: var(--coup-accent); color: var(--coup-ink);
            font: 800 10px/15px Georgia, serif; text-align: center;
        }
        .coup-empty { font-size: .82rem; opacity: .55; }

        .coup-over {
            display: none; padding: .3rem 1rem; font-weight: 800; color: var(--coup-ink);
            background: linear-gradient(145deg, var(--coup-accent-hi), var(--coup-accent));
            box-shadow: 0 0 18px rgba(var(--coup-accent-rgb), .5);
        }
        .coup-over.d-inline-block { display: inline-block; }

        /* ---------- Buttons ---------- */
        .coup-tools { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: .6rem; }
        .coup-actions {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: .7rem;
            max-width: 640px; margin: .5rem auto 0;
        }
        .coup-act {
            display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
            padding: .7rem 1.1rem; border-radius: 14px; cursor: pointer; user-select: none;
            font-weight: 800; letter-spacing: .02em; text-decoration: none !important;
            color: var(--coup-cream) !important;
            background: linear-gradient(160deg, rgba(var(--coup-surface-hi-rgb), .95), rgba(var(--coup-deep-rgb), .95));
            border: 1px solid rgba(var(--coup-accent-rgb), .55);
            box-shadow: 0 6px 16px rgba(var(--coup-shadow-rgb), .45), inset 0 1px 0 rgba(var(--coup-cream-rgb), .18);
            transition: transform .18s, box-shadow .18s, filter .18s;
        }
        .coup-act:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(var(--coup-shadow-rgb), .55), 0 0 16px rgba(var(--coup-accent-rgb), .35); }
        .coup-act:active { transform: translateY(0) scale(.98); }
        .coup-act-main {
            color: var(--coup-ink) !important;
            background: linear-gradient(145deg, var(--coup-accent-hi), var(--coup-accent) 55%, var(--coup-accent-lo));
            border-color: rgba(var(--coup-cream-rgb), .7);
        }
        .coup-act-danger { border-color: var(--coup-red); }
        .coup-act-danger i { color: var(--coup-red); }
        .coup-act.disabled, .coup-act[aria-disabled="true"] { opacity: .4; pointer-events: none; filter: grayscale(.6); }

        /* ---------- Rules ---------- */
        .coup-rules { max-width: 52em; text-align: left; color: var(--coup-cream); }
        .coup-rules-title {
            display: flex; align-items: center; justify-content: center; gap: .6rem; margin-bottom: 1rem;
            font-weight: 800; color: var(--coup-accent-hi);
        }
        .coup-rules-title span {
            display: inline-grid; place-items: center; width: 2.1rem; height: 2.1rem; border-radius: 50%;
            font: 800 1.1rem/1 "Noto Serif SC", Georgia, serif; color: var(--coup-ink);
            background: linear-gradient(145deg, var(--coup-accent-hi), var(--coup-accent));
        }
        .coup-steps { counter-reset: coup; display: grid; gap: .7rem; margin: 0; padding: 0; list-style: none; }
        .coup-steps li {
            counter-increment: coup; position: relative; padding: .8rem 1rem .8rem 3.6rem; line-height: 1.55;
            border-radius: 14px;
            background: linear-gradient(165deg, rgba(var(--coup-surface-hi-rgb), .85), rgba(var(--coup-deep-rgb), .9));
            border: 1px solid rgba(var(--coup-accent-rgb), .3);
            box-shadow: 0 4px 12px rgba(var(--coup-shadow-rgb), .35);
            transition: transform .2s, border-color .2s;
        }
        .coup-steps li:hover { transform: translateX(4px); border-color: rgba(var(--coup-accent-rgb), .75); }
        .coup-steps li::before {
            content: counter(coup); position: absolute; left: .85rem; top: 50%; translate: 0 -50%;
            display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: 10px;
            font: 800 1rem/1 Georgia, serif; color: var(--coup-ink);
            background: linear-gradient(145deg, var(--coup-accent-hi), var(--coup-accent) 55%, var(--coup-accent-lo));
            box-shadow: 0 2px 8px rgba(var(--coup-accent-rgb), .4);
        }
        @media (min-width: 768px) { .coup-steps { grid-template-columns: 1fr 1fr; } }

        @media (max-width: 575.98px) {
            .coup-seal { font-size: 6.5rem; }
            .coup-actions { grid-template-columns: 1fr; }
            .coup-row-label { flex-basis: 6.2em; }
        }
        @media (prefers-reduced-motion: reduce) {
            .coup-hero::before, .coup-card-inner, .coup-title, .coup-status::before { animation: none !important; }
            #ban-co img.coup-flip { animation: none; }
        }
    </style>

    <script src="{{ asset('js/coup.js?v=4') }}"></script>
    <script>
        const COUP_TEXT = {
            red: @json(__('Đỏ')),
            black: @json(__('Đen')),
            inCheck: @json(__('đang bị chiếu')),
            mated: @json(__('bị chiếu bí')),
            noMoves: @json(__('hết nước đi')),
            resigned: @json(__('đã bỏ cuộc')),
            wins: @json(__('thắng')),
            draw: @json(__('Hòa: 60 nước không ăn quân, không lật quân')),
            reveals: @json(__('lật ra')),
            capturedHidden: @json(__('bị ăn khi còn úp')),
            thinking: @json(__('Máy đang nghĩ…')),
            none: @json(__('Chưa có')),
            gameOver: @json(__('Hết trận')),
            confirmResign: @json(__('Bạn chắc chắn muốn bỏ cuộc?')),
            pieces: {
                k: @json(__('Tướng')), a: @json(__('Sĩ')), b: @json(__('Tượng')), n: @json(__('Mã')),
                r: @json(__('Xe')), c: @json(__('Pháo')), p: @json(__('Tốt'))
            }
        };
        const COUP_STORE = 'coup.game.v1';
        const COUP_ORDER = ['r', 'c', 'n', 'b', 'a', 'p'];

        let game = new CoUp();
        let board = null;
        let coupMask = null;
        let coupMode = 'bot';          // 'bot' | 'pvp'
        let coupBotTimer = null;
        let coupBotThinking = false;
        let coupHasMoved = false;
        let coupOrientation = 'red';   // which side is at the bottom (view only)
        let coupPlayer = 'red';        // the human's side against the bot

        try {
            const saved = JSON.parse(localStorage.getItem(COUP_STORE) || 'null');
            if (saved && saved.state && game.load(saved.state) && !game.game_over()) {
                coupMode = saved.mode === 'pvp' ? 'pvp' : 'bot';
                coupOrientation = saved.orientation === 'black' ? 'black' : 'red';
                // games saved before coupPlayer existed: the human was the bottom side
                coupPlayer = (saved.player || coupOrientation) === 'black' ? 'black' : 'red';
                coupHasMoved = game.history().length > 0;
            } else {
                game = new CoUp();
            }
        } catch (e) {
            game = new CoUp();
        }

        function coupSave () {
            try {
                localStorage.setItem(COUP_STORE, JSON.stringify({
                    state: game.exportState(), mode: coupMode, orientation: coupOrientation, player: coupPlayer
                }));
            } catch (e) { /* storage unavailable: the game simply isn't kept */ }
        }

        function coupColorName (c) { return c === 'r' ? COUP_TEXT.red : COUP_TEXT.black; }

        function coupPieceUrl (code) {
            if (config && typeof config.pieceTheme === 'string') return config.pieceTheme.replace('{piece}', code);
            if (config && typeof config.pieceTheme === 'function') return config.pieceTheme(code);
            return $('#piecesUrl').val() + '/img/xiangqipieces/' + $('#piecesTheme').val() + '/' + code + '.svg';
        }

        function coupBotColor () { return coupPlayer === 'red' ? 'b' : 'r'; }
        function coupIsBotTurn () { return coupMode === 'bot' && game.turn() === coupBotColor(); }

        function coupChip (code, count, extraClass, title) {
            return '<span class="coup-chip ' + (extraClass || '') + '" title="' + title + '">' +
                '<img src="' + coupPieceUrl(code) + '" alt="' + title + '">' +
                (count > 1 ? '<b>' + count + '</b>' : '') + '</span>';
        }

        // Hero cards show the piece set currently chosen in the theme switcher.
        function coupRefreshHero () {
            $('img[data-coup-piece]').each(function () {
                this.src = coupPieceUrl($(this).data('coup-piece'));
            });
        }

        function coupRenderLedger () {
            ['r', 'b'].forEach(function (c) {
                const pool = game.unknownPool(c);
                let poolHtml = COUP_ORDER.filter(t => pool[t]).map(t =>
                    coupChip(c + t.toUpperCase(), pool[t], '', COUP_TEXT.pieces[t] + ' ×' + pool[t])).join('');
                $('#coup-pool-' + c).html(poolHtml || '<span class="coup-empty">' + COUP_TEXT.none + '</span>');

                const lost = {};
                game.captured(c).forEach(function (item) {
                    const key = item.type + (item.wasHidden ? '?' : '');
                    lost[key] = (lost[key] || 0) + 1;
                });
                let lostHtml = '';
                COUP_ORDER.forEach(function (t) {
                    [t, t + '?'].forEach(function (key) {
                        if (!lost[key]) return;
                        const hidden = key.length > 1;
                        const title = COUP_TEXT.pieces[t] + ' ×' + lost[key] + (hidden ? ' (' + COUP_TEXT.capturedHidden + ')' : '');
                        lostHtml += coupChip(c + t.toUpperCase(), lost[key], hidden ? 'was-hidden' : '', title);
                    });
                });
                $('#coup-lost-' + c).html(lostHtml || '<span class="coup-empty">' + COUP_TEXT.none + '</span>');
            });
        }

        function coupRevealNote (move) {
            if (!move || !move.revealed) { $('#coup-reveal-note').empty(); return; }
            const code = move.color + move.revealed.toUpperCase();
            $('#coup-reveal-note').html(
                coupColorName(move.color) + ' ' + COUP_TEXT.reveals +
                ' <img src="' + coupPieceUrl(code) + '" alt=""> ' + COUP_TEXT.pieces[move.revealed]);
        }

        function coupUpdateStatus () {
            const res = game.result();
            const turn = game.turn();
            let status;

            if (res) {
                if (res.reason === 'draw') {
                    status = COUP_TEXT.draw;
                } else {
                    const loser = coupColorName(res.winner === 'r' ? 'b' : 'r');
                    const how = res.reason === 'checkmate' ? COUP_TEXT.mated
                        : res.reason === 'resign' ? COUP_TEXT.resigned : COUP_TEXT.noMoves;
                    status = loser + ' ' + how + '. ' + coupColorName(res.winner) + ' ' + COUP_TEXT.wins + '!';
                }
                $('#checkmateText').hide();
                $('#game-over').removeClass('d-none').addClass('d-inline-block');
                $('#header-status').html(': ' + status + ' - ' + COUP_TEXT.gameOver);
            } else {
                status = coupColorName(turn);
                if (game.in_check()) {
                    status += ', ' + coupColorName(turn) + ' ' + COUP_TEXT.inCheck;
                    const viewer = coupMode === 'bot' ? coupPlayer : coupOrientation;
                    if (viewer === (turn === 'r' ? 'red' : 'black')) $('#checkmateText').show();
                } else {
                    $('#checkmateText').hide();
                }
                if (coupBotThinking) status += ' <i class="fas fa-spinner fa-spin" title="' + COUP_TEXT.thinking + '"></i>';
                $('#game-over').removeClass('d-inline-block').addClass('d-none');
                $('#header-status').html(': ' + status);
            }

            $('#game-status').toggleClass('red', turn === 'r' && !res).toggleClass('black', turn === 'b' && !res).html(status);
            $('#coup-undo').toggleClass('disabled', !game.canUndo()).attr('aria-disabled', !game.canUndo());
            $('#coup-resign').toggleClass('disabled', !!res).attr('aria-disabled', !!res);
            $('#coup-mode-bot').toggleClass('active', coupMode === 'bot').attr('aria-pressed', coupMode === 'bot');
            $('#coup-mode-pvp').toggleClass('active', coupMode === 'pvp').attr('aria-pressed', coupMode === 'pvp');
            coupRenderLedger();
        }

        function coupAfterMove (move) {
            if (!move) return;
            if (move.revealed && coupMask) coupMask.flip(move.to);
            coupRevealNote(move);

            if (game.game_over()) {
                const res = game.result();
                if (res && res.reason === 'draw') XiangqiSound.playStalemate(); else XiangqiSound.playCheckmate();
            } else if (!coupHasMoved) {
                XiangqiSound.playOpening();
            } else if (move.check) {
                XiangqiSound.playCheck();
            } else if (move.flags.indexOf('c') !== -1) {
                XiangqiSound.playCapture();
            } else {
                XiangqiSound.playMove();
            }
            coupHasMoved = true;
            coupUpdateStatus();
            coupSave();
            coupMaybeBot();
        }

        function coupMaybeBot () {
            clearTimeout(coupBotTimer);
            coupBotThinking = false;
            if (!coupIsBotTurn() || game.game_over()) { coupUpdateStatus(); return; }
            coupBotThinking = true;
            coupUpdateStatus();
            coupBotTimer = setTimeout(function () {
                coupBotThinking = false;
                if (!coupIsBotTurn() || game.game_over()) return coupUpdateStatus();
                const choice = CoUp.bestMove(game, 2);
                const move = choice ? game.move(choice) : null;
                board.position(game.fen());
                coupAfterMove(move);
            }, 550);
        }

        // ---- Xiangqiboard callbacks (used by drag and by boardClickInteraction)
        function onDragStart (source, piece) {
            if (game.game_over() || coupBotThinking || coupIsBotTurn()) return false;
            if (piece.charAt(0) !== game.turn()) return false;
        }

        let coupPendingMove = null;
        function onDrop (source, target) {
            const move = game.move({ from: source, to: target });
            if (!move) return 'snapback';
            coupPendingMove = move;
        }

        function onSnapEnd () {
            board.position(game.fen());
            $('#FEN').val(game.publicFen());
            const move = coupPendingMove;
            coupPendingMove = null;
            coupAfterMove(move);
        }

        let config = {
            draggable: false,
            position: game.fen(),
            orientation: coupOrientation,
            onDragStart: onDragStart,
            onDrop: onDrop,
            onSnapEnd: onSnapEnd,
            showNotation: true,
            capturedBaseline: 'start'
        };
        board = Xiangqiboard('ban-co', config);
        coupMask = CoUp.attachBoard(board, game, { element: 'ban-co', pieceUrl: coupPieceUrl });
        initBoardClickInteraction(board, game, config);
        $(window).resize(board.resize);

        // Keep the ledger in the chosen piece set when the theme changes.
        if (typeof board.applyTheme === 'function') {
            const applyTheme = board.applyTheme;
            board.applyTheme = function () {
                const result = applyTheme.apply(board, arguments);
                coupMask.refresh();
                coupRenderLedger();
                coupRefreshHero();
                return result;
            };
        }

        // Hero cards follow the theme switcher even if it only flips the <html> attributes.
        new MutationObserver(coupRefreshHero).observe(document.documentElement, {
            attributes: true, attributeFilter: ['data-pieces-theme', 'data-board-theme']
        });

        const coupHistory = game.history({ verbose: true });
        coupRevealNote(coupHistory[coupHistory.length - 1]);
        coupRefreshHero();
        coupUpdateStatus();
        coupMaybeBot();

        // ---- Controls
        $('#coup-mode-bot, #coup-mode-pvp').on('click', function () {
            const mode = $(this).data('mode');
            // Coming from two players, the human takes the side at the bottom.
            if (mode === 'bot' && coupMode !== 'bot') coupPlayer = coupOrientation;
            coupMode = mode;
            coupSave();
            coupMaybeBot();
        });

        // Only turns the board round: sides don't change, so the bot isn't triggered.
        $('#coup-switch').on('click', function () {
            board.flip();
            coupOrientation = board.orientation();
            coupSave();
        });

        $('#coup-undo').on('click', function () {
            if (!game.canUndo()) return;
            clearTimeout(coupBotTimer);
            coupBotThinking = false;
            game.undo();
            // Against the bot, take back its reply too so it's the player's turn again.
            if (coupMode === 'bot' && coupIsBotTurn() && game.canUndo()) game.undo();
            board.position(game.fen());
            const h = game.history({ verbose: true });
            coupRevealNote(h[h.length - 1]);
            XiangqiSound.playMove();
            coupUpdateStatus();
            coupSave();
            coupMaybeBot();
        });

        $('#coup-resign').on('click', function () {
            if (game.game_over()) return;
            const loser = coupMode === 'bot' ? (coupBotColor() === 'r' ? 'b' : 'r') : game.turn();
            const doResign = function () {
                clearTimeout(coupBotTimer);
                coupBotThinking = false;
                game.resign(loser);
                XiangqiSound.playStalemate();
                coupUpdateStatus();
                coupSave();
            };
            if (typeof bootbox === 'undefined') return doResign();
            bootbox.confirm({
                message: COUP_TEXT.confirmResign,
                size: 'small',
                centerVertical: true,
                callback: function (ok) { if (ok) doResign(); }
            });
        });

        $('#coup-new').on('click', function () {
            clearTimeout(coupBotTimer);
            coupBotThinking = false;
            coupHasMoved = false;
            coupPlayer = coupOrientation;   // a new game: play the side at the bottom
            game.reset();
            board.position(game.fen());
            coupMask.refresh();
            $('#coup-reveal-note').empty();
            coupSave();
            coupUpdateStatus();
            coupMaybeBot();
        });
    </script>
@endsection
