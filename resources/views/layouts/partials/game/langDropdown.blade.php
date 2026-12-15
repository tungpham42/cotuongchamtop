{{--
    Arena language dropdown (play layout).

    A floating glass "coin" in the corner of the arena. It opens a small two-column panel with every
    supported language and sends the player to THE SAME PAGE in that language.

    Inputs (all optional):
      $arenaLangUrls  [locale => path] the current page in every locale. Rooms set this in room_master
                      (the room code stays, the path segments follow config('locales.paths')).
      $langUrls       fallback: the page-level paths set by localized_page_data().
      otherwise       each language's home page.
      $showLangDropdown  false hides the control (same opt-out style as $showShareThis).
      $langPlacement  'topbar' docks it in the flow of a toolbar (room top bar, inside .zg-tools);
                      default is the floating top-right corner.
    Responsive: >= 768px a dropdown anchored under the button; below that a bottom sheet with a scrim,
    so the panel can never overflow a narrow screen.

    Theming: nothing here has a colour of its own. Every colour, glow and shadow comes from the --xq-*
    tokens that html[data-board-theme] and html[data-pieces-theme] already set (see common/criticalCSS),
    so the dropdown re-skins itself when the player changes board or pieces. The current piece set's
    General (rK.svg) is the watermark in the panel, like the brand logo in the site header.

    Reposition without touching the CSS:  .xq-lang { --xq-lang-top: 10px; --xq-lang-right: 10px; }
--}}
@php
    $xqLangCodes = config('locales.supported', []);
    $xqLangLabels = config('locales.labels', []);
    $xqLangFlags = config('locales.flags', []);
    $xqLangActive = app()->getLocale();
    $xqDock = ($langPlacement ?? 'fixed') === 'topbar';

    $xqLangPaths = is_array($arenaLangUrls ?? null)
        ? $arenaLangUrls
        : (is_array($langUrls ?? null) ? $langUrls : localized_alternate_paths('home'));

    // Same source and fallback as the site header's brand logo.
    $xqDefaultPieces = config('xq_themes.bundles.' . config('xq_themes.default', 'default') . '.pieces', 'cozy');
    $xqPieceSets = collect(config('xq_themes.bundles', []))->pluck('pieces')->unique()->filter();
@endphp

@if (($showLangDropdown ?? true) && count($xqLangCodes) > 1)
<style>
    /* ---- Arena language dropdown ------------------------------------------------------------- */
    .xq-lang {
        --xq-lang-r: 16px;
        --xq-lang-ink: var(--xq-cream);
        --xq-lang-piece: url("{{ asset("img/xiangqipieces/$xqDefaultPieces/rK.svg") }}");
        position: fixed;
        top: calc(env(safe-area-inset-top, 0px) + var(--xq-lang-top, 10px));
        right: calc(env(safe-area-inset-right, 0px) + var(--xq-lang-right, 10px));
        z-index: 1035; /* above the board UI, below Bootstrap modals (1050) */
        font-family: inherit;
        line-height: 1;
    }
    /* docked in the room top bar (inside .zg-tools): in the flow, same height as the square tool buttons */
    .xq-lang.xq-lang--dock {
        position: relative;
        top: auto;
        right: auto;
        display: flex;
        align-items: center;
        flex: 0 0 auto;
    }
    .xq-lang--dock .xq-lang__btn { height: 38px; }
@foreach ($xqPieceSets as $xqSet)
    html[data-pieces-theme="{{ $xqSet }}"] .xq-lang { --xq-lang-piece: url("{{ asset("img/xiangqipieces/$xqSet/rK.svg") }}"); }
@endforeach

    /* trigger: flag coin + code + chevron */
    .xq-lang .xq-lang__btn {
        all: unset;
        box-sizing: border-box;
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        height: 40px;
        padding: 0 .8rem 0 5px;
        cursor: pointer;
        color: var(--xq-lang-ink);
        font-family: inherit;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .1em;
        background: linear-gradient(145deg, rgba(var(--xq-surface-hi-rgb), .8), rgba(var(--xq-surface-lo-rgb), .8));
        -webkit-backdrop-filter: var(--glass-blur, blur(14px));
        backdrop-filter: var(--glass-blur, blur(14px));
        box-shadow:
            0 0 0 1px rgba(var(--xq-accent-rgb), .55),
            0 8px 22px rgba(var(--xq-shadow-rgb), .5),
            inset 0 1px 0 rgba(var(--xq-highlight-rgb), .16);
        transition: transform .25s cubic-bezier(.2, .9, .3, 1.25), box-shadow .25s ease;
        -webkit-user-select: none;
        user-select: none;
    }
    .xq-lang .xq-lang__btn:hover {
        transform: translateY(-1px);
        box-shadow:
            0 0 0 1px rgba(var(--xq-accent-hi-rgb), .9),
            0 10px 26px rgba(var(--xq-shadow-rgb), .55),
            0 0 20px rgba(var(--xq-glow-rgb), .4);
    }
    .xq-lang .xq-lang__btn:focus-visible {
        outline: 2px solid var(--xq-accent-hi);
        outline-offset: 3px;
    }
    .xq-lang.is-open .xq-lang__btn {
        box-shadow:
            0 0 0 1px var(--xq-accent-hi),
            0 10px 26px rgba(var(--xq-shadow-rgb), .55),
            0 0 22px rgba(var(--xq-glow-rgb), .5);
    }

    /* flags are round "coins"; the filter is the same one the pieces on the board use */
    .xq-lang .xq-lang__coin,
    .xq-lang .xq-lang__flag {
        flex: 0 0 auto;
        display: inline-block;
        border-radius: 50%;
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }
    .xq-lang .xq-lang__coin {
        width: 30px;
        height: 30px;
        box-shadow: 0 0 0 2px rgba(var(--xq-accent-rgb), .95), 0 0 0 3px rgba(var(--xq-shadow-rgb), .5);
        filter: var(--xq-piece-filter);
    }
    .xq-lang .xq-lang__flag {
        width: 24px;
        height: 24px;
        box-shadow: 0 0 0 1px rgba(var(--xq-shadow-rgb), .55);
    }
    .xq-lang .xq-lang__chev {
        width: 11px;
        height: 11px;
        opacity: .75;
        transition: transform .3s cubic-bezier(.2, .9, .3, 1.25);
    }
    .xq-lang.is-open .xq-lang__chev { transform: rotate(180deg); }

    .xq-lang .xq-lang__scrim { display: none; }

    /* panel */
    .xq-lang .xq-lang__panel {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        width: min(310px, calc(100vw - 20px));
        padding: 12px;
        overflow: hidden;
        border-radius: calc(var(--xq-lang-r) + 6px);
        color: var(--xq-lang-ink);
        background:
            radial-gradient(120% 90% at 100% 0%, rgba(var(--xq-accent-rgb), .16), transparent 62%),
            rgba(var(--xq-surface-rgb), .88);
        -webkit-backdrop-filter: var(--glass-blur, blur(14px));
        backdrop-filter: var(--glass-blur, blur(14px));
        border: 1px solid rgba(var(--xq-accent-rgb), .5);
        box-shadow: 0 22px 54px rgba(var(--xq-shadow-deep-rgb), .65), 0 0 30px rgba(var(--xq-glow-rgb), .2);
        transform-origin: 100% 0;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-8px) scale(.94);
        transition: opacity .18s ease, transform .3s cubic-bezier(.2, .9, .3, 1.25), visibility 0s linear .3s;
    }
    .xq-lang.is-open .xq-lang__panel {
        opacity: 1;
        visibility: visible;
        transform: none;
        transition-delay: 0s;
    }
    /* the current piece set's General, ghosted in the corner */
    .xq-lang .xq-lang__panel::before {
        content: "";
        position: absolute;
        top: -26px;
        right: -26px;
        width: 128px;
        height: 128px;
        background: var(--xq-lang-piece) center / contain no-repeat;
        opacity: .1;
        transform: rotate(14deg);
        pointer-events: none;
    }
    .xq-lang .xq-lang__title {
        position: relative;
        margin: 0 0 10px 4px;
        font-size: .64rem;
        font-weight: 800;
        letter-spacing: .22em;
        text-transform: uppercase;
        color: var(--xq-accent);
    }
    .xq-lang .xq-lang__list {
        position: relative;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .xq-lang .xq-lang__item {
        display: flex;
        align-items: center;
        gap: .55rem;
        min-width: 0;
        padding: 8px 10px;
        border-radius: var(--xq-lang-r);
        color: var(--xq-lang-ink);
        font-size: .82rem;
        font-weight: 600;
        line-height: 1.15;
        text-decoration: none;
        background: rgba(var(--xq-surface-lo-rgb), .5);
        box-shadow: inset 0 0 0 1px rgba(var(--xq-accent-rgb), .12);
        transition: transform .18s ease, background .18s ease, box-shadow .18s ease;
    }
    .xq-lang .xq-lang__item:hover,
    .xq-lang .xq-lang__item:focus-visible {
        outline: none;
        color: var(--xq-lang-ink);
        text-decoration: none;
        transform: translateY(-1px);
        background: rgba(var(--xq-accent-rgb), .18);
        box-shadow: inset 0 0 0 1px rgba(var(--xq-accent-rgb), .65), 0 6px 16px rgba(var(--xq-glow-rgb), .25);
    }
    .xq-lang .xq-lang__name {
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .xq-lang .xq-lang__item.is-active {
        color: var(--xq-ink);
        background: linear-gradient(145deg, var(--xq-accent-hi), var(--xq-accent-lo));
        box-shadow: 0 6px 16px rgba(var(--xq-glow-rgb), .4), inset 0 1px 0 rgba(255, 255, 255, .55);
    }
    .xq-lang .xq-lang__item.is-active .xq-lang__flag { box-shadow: 0 0 0 1.5px rgba(var(--xq-ink-rgb), .55); }
    .xq-lang .xq-lang__tick {
        flex: 0 0 auto;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--xq-ink);
        opacity: 0;
    }
    .xq-lang .xq-lang__item.is-active .xq-lang__tick { opacity: .7; }
    .xq-lang.is-leaving { opacity: .6; pointer-events: none; transition: opacity .2s ease; }

    /* ---- the pieces set gives it its character ---- */
    html[data-pieces-theme="golden"] .xq-lang { --xq-lang-r: 10px; }
    html[data-pieces-theme="golden"] .xq-lang .xq-lang__btn,
    html[data-pieces-theme="golden"] .xq-lang .xq-lang__panel {
        box-shadow:
            0 0 0 1px rgba(var(--xq-rim-rgb), .7),
            inset 0 0 0 3px rgba(var(--xq-shadow-deep-rgb), .55),
            inset 0 0 0 4px rgba(var(--xq-rim-rgb), .5),
            0 14px 34px rgba(var(--xq-shadow-deep-rgb), .6),
            0 0 22px rgba(var(--xq-rim-rgb), .25);
    }
    html[data-pieces-theme="floral"] .xq-lang { --xq-lang-r: 20px; }
    html[data-pieces-theme="floral"] .xq-lang .xq-lang__panel {
        box-shadow: 0 22px 54px rgba(var(--xq-shadow-deep-rgb), .6), 0 0 34px rgba(var(--xq-fx-glow-rgb), .32);
    }
    html[data-pieces-theme="wooden"] .xq-lang { --xq-lang-r: 12px; }
    html[data-pieces-theme="wooden"] .xq-lang .xq-lang__panel {
        background:
            repeating-linear-gradient(92deg, rgba(var(--xq-wood-rgb), .22) 0 2px, transparent 2px 9px),
            rgba(var(--xq-surface-rgb), .9);
        border-color: rgba(var(--xq-wood-rgb), .9);
    }

    /* ---- light mode ---- */
    html[data-theme="light"] .xq-lang { --xq-lang-ink: var(--xq-ink); }
    html[data-theme="light"] .xq-lang .xq-lang__btn {
        background: linear-gradient(145deg, rgba(var(--xq-cream-rgb), .94), rgba(var(--xq-paper-rgb), .9));
    }
    html[data-theme="light"] .xq-lang .xq-lang__panel {
        background:
            radial-gradient(120% 90% at 100% 0%, rgba(var(--xq-accent-rgb), .25), transparent 62%),
            rgba(var(--xq-paper-rgb), .95);
    }
    html[data-theme="light"] .xq-lang .xq-lang__title { color: var(--xq-primary); }
    html[data-theme="light"] .xq-lang .xq-lang__item { background: rgba(var(--xq-cream-rgb), .7); }

    @media (max-width: 767.98px) {
        .xq-lang .xq-lang__btn { height: 34px; padding: 0 .5rem 0 4px; gap: .3rem; }
        .xq-lang--dock .xq-lang__btn { height: 34px; }
        .xq-lang .xq-lang__coin { width: 26px; height: 26px; }
        .xq-lang .xq-lang__code { display: none; }

        /* bottom sheet: anchored to the screen, not to the button */
        .xq-lang .xq-lang__scrim {
            display: block;
            position: fixed;
            inset: 0;
            background: rgba(var(--xq-shadow-deep-rgb), .6);
            -webkit-backdrop-filter: blur(3px);
            backdrop-filter: blur(3px);
            opacity: 0;
            visibility: hidden;
            transition: opacity .25s ease, visibility 0s linear .25s;
        }
        .xq-lang.is-open .xq-lang__scrim { opacity: 1; visibility: visible; transition-delay: 0s; }
        .xq-lang .xq-lang__panel,
        .xq-lang--dock .xq-lang__panel {
            position: fixed;
            top: auto;
            right: 0;
            bottom: 0;
            left: 0;
            width: auto;
            max-height: 82vh;
            max-height: 82dvh;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 14px 14px calc(16px + env(safe-area-inset-bottom, 0px));
            border-width: 1px 0 0;
            border-radius: 22px 22px 0 0;
            transform-origin: 50% 100%;
            transform: translateY(28px);
        }
        .xq-lang.is-open .xq-lang__panel { transform: none; }
        .xq-lang .xq-lang__title { margin-bottom: 12px; text-align: center; }
        .xq-lang .xq-lang__item { padding: 12px; font-size: .92rem; }
        .xq-lang .xq-lang__flag { width: 26px; height: 26px; }
    }
    @media (max-width: 359.98px) {
        .xq-lang .xq-lang__panel,
        .xq-lang--dock .xq-lang__panel { padding-left: 10px; padding-right: 10px; }
        .xq-lang .xq-lang__list { gap: 5px; }
        .xq-lang .xq-lang__item { gap: .45rem; padding: 12px 8px; font-size: .88rem; }
        .xq-lang .xq-lang__tick { display: none; }
    }
    @media (max-width: 767.98px) and (orientation: landscape) {
        .xq-lang .xq-lang__list { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (prefers-reduced-motion: reduce) {
        .xq-lang .xq-lang__btn,
        .xq-lang .xq-lang__chev,
        .xq-lang .xq-lang__panel,
        .xq-lang .xq-lang__scrim,
        .xq-lang .xq-lang__item { transition: none; }
    }
    @media print { .xq-lang { display: none; } }
</style>

<div class="xq-lang{{ $xqDock ? ' xq-lang--dock' : '' }}" id="xqLang">
    <button type="button" class="xq-lang__btn" id="xqLangBtn" aria-haspopup="true" aria-expanded="false" aria-controls="xqLangPanel"
            aria-label="{{ __('Ngôn ngữ') }}: {{ $xqLangLabels[$xqLangActive] ?? strtoupper($xqLangActive) }}">
        <span class="xq-lang__coin fi fis fi-{{ $xqLangFlags[$xqLangActive] ?? $xqLangActive }}" aria-hidden="true"></span>
        <span class="xq-lang__code">{{ strtoupper($xqLangActive) }}</span>
        <svg class="xq-lang__chev" viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>

    <div class="xq-lang__scrim" id="xqLangScrim" aria-hidden="true"></div>

    <div class="xq-lang__panel" id="xqLangPanel" role="group" aria-label="{{ __('Ngôn ngữ') }}">
        <p class="xq-lang__title">{{ __('Ngôn ngữ') }}</p>
        <ul class="xq-lang__list">
            @foreach ($xqLangCodes as $xqCode)
                @php
                    $xqPath = $xqLangPaths[$xqCode] ?? localized_path('home', [], $xqCode);
                    $xqIsActive = $xqCode === $xqLangActive;
                @endphp
                <li>
                    <a class="xq-lang__item{{ $xqIsActive ? ' is-active' : '' }}" href="{{ url($xqPath) }}" hreflang="{{ $xqCode }}" lang="{{ $xqCode }}" rel="alternate"@if ($xqIsActive) aria-current="true"@endif>
                        <span class="xq-lang__flag fi fis fi-{{ $xqLangFlags[$xqCode] ?? $xqCode }}" aria-hidden="true"></span>
                        <span class="xq-lang__name">{{ $xqLangLabels[$xqCode] ?? strtoupper($xqCode) }}</span>
                        <span class="xq-lang__tick" aria-hidden="true"></span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById('xqLang');
    if (!root) { return; }
    var btn = document.getElementById('xqLangBtn');
    var panel = document.getElementById('xqLangPanel');
    var scrim = document.getElementById('xqLangScrim');
    var items = Array.prototype.slice.call(panel.querySelectorAll('.xq-lang__item'));

    function isOpen() { return root.classList.contains('is-open'); }

    function setOpen(open, focusItem) {
        root.classList.toggle('is-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open && focusItem) {
            var current = panel.querySelector('[aria-current]') || items[0];
            if (current) { current.focus({ preventScroll: true }); }
        }
    }

    // detail === 0: opened from the keyboard, so move focus into the list.
    btn.addEventListener('click', function (e) { setOpen(!isOpen(), e.detail === 0); });

    // Mobile bottom sheet: tapping the dimmed area closes it.
    if (scrim) { scrim.addEventListener('click', function () { setOpen(false); }); }

    document.addEventListener('pointerdown', function (e) {
        if (isOpen() && !root.contains(e.target)) { setOpen(false); }
    });

    root.addEventListener('focusout', function (e) {
        if (isOpen() && e.relatedTarget && !root.contains(e.relatedTarget)) { setOpen(false); }
    });

    root.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen()) {
            setOpen(false);
            btn.focus();
            return;
        }
        var i = items.indexOf(document.activeElement);
        if (i === -1 && e.target === btn && e.key === 'ArrowDown') {
            e.preventDefault();
            setOpen(true, true);
            return;
        }
        if (i === -1) { return; }
        var next = null;
        if (e.key === 'ArrowDown' || e.key === 'ArrowRight') { next = items[(i + 1) % items.length]; }
        else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') { next = items[(i - 1 + items.length) % items.length]; }
        else if (e.key === 'Home') { next = items[0]; }
        else if (e.key === 'End') { next = items[items.length - 1]; }
        if (next) { e.preventDefault(); next.focus(); }
    });

    // Feedback while the next page loads.
    items.forEach(function (a) {
        a.addEventListener('click', function () {
            if (!a.hasAttribute('aria-current')) { root.classList.add('is-leaving'); }
        });
    });
})();
</script>
@endif
