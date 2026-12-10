{{--
    "Cờ úp" badge for room_master.blade.php. Replace
        <span class="badge badge-warning ml-1">{{ __('Cờ úp') }}</span>
    with
        @include('partials.coup-badge')
    (save this file as resources/views/partials/coup-badge.blade.php).
    Colours come from the --xq-* tokens, so it follows data-board-theme and the
    accent that data-pieces-theme sets.
--}}
@once
<style>
    .xq-coup-badge {
        --cb-accent: var(--xq-accent, #ffc861);
        --cb-accent-rgb: var(--xq-accent-rgb, 255, 200, 97);
        --cb-hi: var(--xq-accent-hi, #ffd98a);
        --cb-lo: var(--xq-accent-lo, #f0a93e);
        --cb-primary: var(--xq-primary, #a8402c);
        --cb-primary-lt: var(--xq-primary-light, #ee7a5f);

        position: relative;
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        margin-left: .5rem;
        padding: .22rem .75rem .22rem .25rem;
        vertical-align: middle;
        border-radius: 999px;
        overflow: hidden;
        isolation: isolate;
        font-size: .8rem;
        font-weight: 800;
        letter-spacing: .05em;
        line-height: 1.2;
        color: var(--cb-hi);
        text-shadow: 0 0 8px rgba(var(--cb-accent-rgb), .7), 0 1px 1px rgba(0, 0, 0, .6);
        background: linear-gradient(145deg,
            rgba(var(--xq-surface-hi-rgb, 62, 34, 25), .96),
            rgba(var(--xq-surface-deep-rgb, 31, 17, 12), .98));
        border: 1px solid var(--cb-accent);
        box-shadow:
            inset 0 1px 0 rgba(255, 255, 255, .18),
            0 0 12px rgba(var(--cb-accent-rgb), .45),
            0 3px 8px rgba(var(--xq-shadow-rgb, 18, 7, 4), .5);
        animation: xq-coup-badge-glow 2.6s ease-in-out infinite;
    }
    /* shimmer sweep */
    .xq-coup-badge::after {
        content: "";
        position: absolute;
        top: 0;
        bottom: 0;
        left: -60%;
        width: 40%;
        z-index: -1;
        background: linear-gradient(105deg, transparent, rgba(255, 255, 255, .28), transparent);
        transform: skewX(-20deg);
        animation: xq-coup-badge-sweep 3.6s ease-in-out infinite;
    }
    /* face-down piece */
    .xq-coup-badge__piece {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.35rem;
        height: 1.35rem;
        border-radius: 50%;
        font-size: .8rem;
        font-weight: 900;
        color: var(--cb-hi);
        background:
            radial-gradient(circle at 32% 28%, rgba(var(--cb-accent-rgb), .4), transparent 55%),
            linear-gradient(145deg, var(--cb-primary-lt), var(--cb-primary) 70%);
        box-shadow:
            inset 0 0 0 1.5px var(--cb-accent),
            inset 0 0 0 3px rgba(0, 0, 0, .3),
            var(--xq-piece-shadow, 0 1px 2px rgba(0, 0, 0, .6));
        animation: xq-coup-badge-flip 4s cubic-bezier(.4, 0, .2, 1) infinite;
    }
    @keyframes xq-coup-badge-glow {
        0%, 100% { box-shadow: inset 0 1px 0 rgba(255,255,255,.18), 0 0 8px rgba(var(--cb-accent-rgb), .35), 0 3px 8px rgba(var(--xq-shadow-rgb, 18, 7, 4), .5); }
        50%      { box-shadow: inset 0 1px 0 rgba(255,255,255,.18), 0 0 18px rgba(var(--cb-accent-rgb), .7),  0 3px 8px rgba(var(--xq-shadow-rgb, 18, 7, 4), .5); }
    }
    @keyframes xq-coup-badge-sweep {
        0%, 60% { left: -60%; }
        100%    { left: 140%; }
    }
    @keyframes xq-coup-badge-flip {
        0%, 70%   { transform: rotateY(0); }
        85%, 100% { transform: rotateY(360deg); }
    }
    @media (prefers-reduced-motion: reduce) {
        .xq-coup-badge, .xq-coup-badge::after, .xq-coup-badge__piece { animation: none; }
    }
</style>
@endonce
<span class="xq-coup-badge" title="{{ __('Cờ úp') }}"><span class="xq-coup-badge__piece" aria-hidden="true">?</span>{{ __('Cờ úp') }}</span>
