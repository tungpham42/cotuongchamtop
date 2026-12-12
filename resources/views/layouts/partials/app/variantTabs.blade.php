{{-- Cờ tướng / Cờ úp tabs above a room list. The open tab lives in ?variant= so pagination keeps it.
     Styled purely from the --xq-* tokens, which follow html[data-board-theme] (palette, surfaces, rim)
     and html[data-pieces-theme] (accent, piece shadow), so every board + pieces pair re-skins the tabs. --}}
@php $coupTab = hidden_pieces_tab(); @endphp
<style>
    .xq-variant-tabs {
        --vt-accent: var(--xq-accent, #ffc861);
        --vt-accent-rgb: var(--xq-accent-rgb, 255, 200, 97);
        --vt-accent-hi: var(--xq-accent-hi, #ffd98a);
        --vt-accent-lo: var(--xq-accent-lo, #f0a93e);
        --vt-surface-rgb: var(--xq-surface-rgb, 46, 26, 19);
        --vt-deep-rgb: var(--xq-surface-deep-rgb, 31, 17, 12);
        --vt-shadow-rgb: var(--xq-shadow-rgb, 18, 7, 4);
        --vt-rim-rgb: var(--xq-rim-rgb, 255, 215, 0);
        --vt-cream: var(--xq-cream, #fff6e4);
        --vt-ink: var(--xq-ink, #3a1f14);
        --vt-red: var(--xq-primary-light, #ee7a5f);
        --vt-red-rgb: var(--xq-primary-light-rgb, 238, 122, 95);
        position: relative;
        display: flex;
        gap: 6px;
        margin: 0 0 1.25rem;
        padding: 6px;
        border-radius: 18px;
        background:
            linear-gradient(180deg, rgba(var(--vt-surface-rgb), .92), rgba(var(--vt-deep-rgb), .96));
        border: 1px solid rgba(var(--vt-accent-rgb), .45);
        box-shadow:
            inset 0 1px 0 rgba(255, 255, 255, .08),
            inset 0 -10px 24px rgba(var(--vt-shadow-rgb), .45),
            0 10px 26px rgba(var(--vt-shadow-rgb), .45);
    }
    .xq-variant-tabs .xq-vt {
        position: relative;
        flex: 1 1 0;
        min-width: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: .7rem;
        padding: .7rem .9rem;
        border-radius: 13px;
        color: rgba(var(--vt-accent-rgb), .8);
        background: transparent;
        text-decoration: none !important;
        line-height: 1.15;
        overflow: hidden;
        isolation: isolate;
        transition: color .2s ease, background .25s ease, transform .2s ease, box-shadow .25s ease;
    }
    .xq-variant-tabs .xq-vt:hover,
    .xq-variant-tabs .xq-vt:focus-visible {
        color: var(--vt-accent-hi);
        background: rgba(var(--vt-accent-rgb), .1);
        transform: translateY(-1px);
    }
    .xq-variant-tabs .xq-vt:focus-visible {
        outline: 2px solid var(--vt-accent);
        outline-offset: 2px;
    }

    /* the piece token: a lathe-turned disc, like a xiangqi piece */
    .xq-variant-tabs .xq-vt-piece {
        flex: 0 0 auto;
        width: 2.5rem;
        height: 2.5rem;
        display: grid;
        place-items: center;
        border-radius: 50%;
        font-size: 1.2rem;
        font-weight: 800;
        font-family: "Noto Serif SC", "Noto Serif JP", "Plus Jakarta Sans", serif;
        color: var(--vt-red);
        background:
            radial-gradient(circle at 32% 26%, #fff 0, var(--vt-cream) 38%, var(--xq-paper, #f7e7c6) 100%);
        box-shadow:
            inset 0 0 0 2px rgba(var(--vt-red-rgb), .85),
            inset 0 0 0 4px var(--vt-cream),
            inset 0 0 0 5px rgba(var(--vt-red-rgb), .5),
            var(--xq-tb-piece-shadow, rgba(0, 0, 0, .6)) 0 3px 6px;
        filter: var(--xq-piece-filter, none);
        transition: transform .3s cubic-bezier(.3, 1.6, .5, 1);
    }
    /* face-down piece: dark back, the "?" glows in the accent colour */
    .xq-variant-tabs .xq-vt-piece.is-hidden {
        color: var(--vt-accent-hi);
        background: radial-gradient(circle at 32% 26%, var(--xq-surface-hi, #3e2219) 0, var(--xq-surface, #2e1a13) 55%, var(--xq-surface-deep, #1f110c) 100%);
        box-shadow:
            inset 0 0 0 2px rgba(var(--vt-accent-rgb), .9),
            inset 0 0 0 4px rgba(var(--vt-deep-rgb), 1),
            inset 0 0 0 5px rgba(var(--vt-accent-rgb), .4),
            var(--xq-tb-piece-shadow, rgba(0, 0, 0, .6)) 0 3px 6px;
        text-shadow: 0 0 8px rgba(var(--vt-accent-rgb), .9);
    }
    .xq-variant-tabs .xq-vt:hover .xq-vt-piece { transform: rotate(-8deg) scale(1.08); }

    .xq-variant-tabs .xq-vt-text { display: flex; flex-direction: column; align-items: flex-start; min-width: 0; }
    .xq-variant-tabs .xq-vt-title { font-weight: 800; font-size: 1.05rem; letter-spacing: .01em; white-space: nowrap; }
    .xq-variant-tabs .xq-vt-sub { font-size: .72rem; opacity: .75; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }

    /* active: glowing accent plate, lifted, with a sheen sweep and a pointer to the list below */
    .xq-variant-tabs .xq-vt.is-active {
        color: var(--vt-ink);
        background: linear-gradient(180deg, var(--vt-accent-hi), var(--vt-accent) 55%, var(--vt-accent-lo));
        box-shadow:
            inset 0 1px 0 rgba(255, 255, 255, .6),
            inset 0 -3px 0 rgba(var(--vt-shadow-rgb), .25),
            0 0 0 1px rgba(var(--vt-rim-rgb), .5),
            0 6px 18px rgba(var(--vt-accent-rgb), .45);
        transform: translateY(-1px);
        cursor: default;
    }
    .xq-variant-tabs .xq-vt.is-active .xq-vt-sub { opacity: .85; }
    .xq-variant-tabs .xq-vt.is-active .xq-vt-piece { transform: scale(1.06); }
    .xq-variant-tabs .xq-vt.is-active::before {
        content: "";
        position: absolute;
        top: 0; bottom: 0; left: -60%;
        width: 40%;
        z-index: -1;
        background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .55), transparent);
        transform: skewX(-18deg);
        animation: xq-vt-sheen 4.5s ease-in-out infinite;
    }
    .xq-variant-tabs .xq-vt.is-active::after {
        content: "";
        position: absolute;
        left: 50%; bottom: -1px;
        width: 14px; height: 7px;
        transform: translateX(-50%);
        background: var(--vt-ink);
        clip-path: polygon(0 0, 100% 0, 50% 100%);
        opacity: .55;
    }
    @keyframes xq-vt-sheen {
        0%, 55% { left: -60%; }
        100% { left: 130%; }
    }

    @media (max-width: 575.98px) {
        .xq-variant-tabs { padding: 4px; gap: 4px; border-radius: 14px; }
        .xq-variant-tabs .xq-vt { flex-direction: column; gap: .3rem; padding: .55rem .4rem; }
        .xq-variant-tabs .xq-vt-text { align-items: center; text-align: center; }
        .xq-variant-tabs .xq-vt-piece { width: 2.1rem; height: 2.1rem; font-size: 1rem; }
        .xq-variant-tabs .xq-vt-title { font-size: .95rem; }
        .xq-variant-tabs .xq-vt-sub { display: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .xq-variant-tabs .xq-vt, .xq-variant-tabs .xq-vt-piece { transition: none; }
        .xq-variant-tabs .xq-vt.is-active::before { animation: none; display: none; }
    }
</style>
<nav id="result-board" class="xq-variant-tabs" aria-label="{{ __('Cờ tướng') }} / {{ __('Cờ úp') }}">
    <a class="xq-vt {{ $coupTab ? '' : 'is-active' }}" @if (!$coupTab) aria-current="page" @endif
        href="{{ request()->fullUrlWithQuery(['variant' => null, 'page' => null]) }}#result-board">
        <span class="xq-vt-piece" aria-hidden="true">帥</span>
        <span class="xq-vt-text">
            <span class="xq-vt-title">{{ __('Cờ tướng') }}</span>
        </span>
    </a>
    <a class="xq-vt {{ $coupTab ? 'is-active' : '' }}" @if ($coupTab) aria-current="page" @endif
        href="{{ request()->fullUrlWithQuery(['variant' => 'coup', 'page' => null]) }}#result-board">
        <span class="xq-vt-piece is-hidden" aria-hidden="true">?</span>
        <span class="xq-vt-text">
            <span class="xq-vt-title">{{ __('Cờ úp') }}</span>
        </span>
    </a>
</nav>
