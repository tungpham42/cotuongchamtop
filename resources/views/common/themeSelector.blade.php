{{--
    Theme picker: board + piece-set bundles (config/xq_themes.php) and light / dark mode.

    Two placements share this one component:
      @include('common.themeSelector')                          -> floating "Tùy chỉnh" button (board pages)
      @include('common.themeSelector', ['variant' => 'header']) -> round palette icon in the site header

    Both can be on the same page. The script and styles are printed once (@once), every picker is
    found through data-ts-* attributes, and applying a theme in one picker updates the others.
--}}
@php
    $variant = ($variant ?? 'floating') === 'header' ? 'header' : 'floating';
    $isHeader = $variant === 'header';

    $themeBundles = config('xq_themes.bundles', []);
    $defaultBundleKey = config('xq_themes.default', 'default');
    $defaultBundle = $themeBundles[$defaultBundleKey] ?? reset($themeBundles);

    // The floating variant keeps its original ids (existing CSS / scripts may target them).
    $panelId = $isHeader ? 'cz-theme-panel' : 'theme-selector-panel';
@endphp
<div class="theme-selector-wrapper {{ $isHeader ? 'theme-selector-wrapper--header' : 'mt-2' }}" data-ts-root data-ts-variant="{{ $variant }}">

    @if ($isHeader)
        <button type="button" class="cz-theme-btn" data-ts-toggle
                aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $panelId }}"
                aria-label="{{ __('Đổi giao diện') }}" title="{{ __('Đổi giao diện') }}">
            <i class="fas fa-palette" aria-hidden="true"></i>
        </button>
    @endif

    <div class="theme-selector-panel" id="{{ $panelId }}" data-ts-panel role="dialog" aria-label="{{ __("Đổi giao diện") }}">
        {{-- Themes are bundles: one board + one piece set, applied together (config/xq_themes.php). --}}
        <div class="theme-section mt-3">
            <h6 class="theme-title">
                <i class="fas fa-palette"></i> {{ __("themes.heading") }}
            </h6>
            <div class="theme-bundles" role="group" aria-label="{{ __("themes.heading") }}">
                @foreach ($themeBundles as $bundleKey => $bundle)
                    @php $bundleName = __("themes.names.{$bundleKey}"); @endphp
                    <button type="button" class="theme-bundle" aria-pressed="false"
                            data-bundle="{{ $bundleKey }}" data-board="{{ $bundle['board'] }}" data-pieces="{{ $bundle['pieces'] }}"
                            title="{{ $bundleName }}"
                            style="--tb-board: url('{{ asset('img/xiangqiboards/' . $bundle['board'] . '.svg') }}')">
                        <span class="theme-bundle-preview" aria-hidden="true">
                            <img class="tb-piece" src="{{ asset('img/xiangqipieces/' . $bundle['pieces'] . '/rK.svg') }}" alt="" loading="lazy" onerror="this.style.display='none'" />
                            <img class="tb-piece" src="{{ asset('img/xiangqipieces/' . $bundle['pieces'] . '/bK.svg') }}" alt="" loading="lazy" onerror="this.style.display='none'" />
                        </span>
                        <span class="theme-bundle-name">{{ $bundleName }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="theme-section mt-3">
            <div class="text-center">
                <button type="button" class="btn btn-danger btn-sm px-4" data-ts-apply @unless ($isHeader) id="apply-theme-btn" @endunless>
                    <i class="fas fa-check"></i> {{ __("Áp dụng Theme") }}
                </button>
            </div>
        </div>
    </div>

    @unless ($isHeader)
        <button type="button" class="theme-toggle-btn btn btn-dark" id="theme-toggle-btn" data-ts-toggle
                aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $panelId }}">
            <i class="fas fa-palette"></i>
            <span class="theme-toggle-text">{{ __("Tùy chỉnh") }}</span>
        </button>
    @endunless

    @auth
        <form method="POST" action="{{ localized_url('change.ui') }}" style="display: none;" data-ts-form
              @unless ($isHeader) id="theme-apply-form" @endunless>
            @csrf
            <input type="hidden" name="board_theme" @unless ($isHeader) id="boardTheme" @endunless value="{{ auth()->user()->board_theme ?: $defaultBundle['board'] }}">
            <input type="hidden" name="pieces_theme" @unless ($isHeader) id="piecesTheme" @endunless value="{{ auth()->user()->pieces_theme ?: $defaultBundle['pieces'] }}">
        </form>
    @endauth
</div>

@once
<style>
    /* ---- Header placement: round icon button + dropdown panel under it ---- */
    .theme-selector-wrapper--header {
        position: relative;
        inset: auto;
        margin: 0;
        display: flex;
        align-items: center;
        z-index: auto;
        pointer-events: all;
    }
    .cz-theme-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        width: 40px;
        height: 40px;
        padding: 0;
        border-radius: 50%;
        border: 1px solid rgba(255, 255, 255, .22);
        background: rgba(255, 255, 255, .08);
        color: inherit;
        font-size: 1.05rem;
        line-height: 1;
        cursor: pointer;
        transition: background-color .2s, border-color .2s;
    }
    .cz-theme-btn i { transition: transform .25s ease; }
    .cz-theme-btn:hover,
    .cz-theme-btn[aria-expanded="true"] {
        background: rgba(255, 255, 255, .18);
        border-color: rgba(255, 255, 255, .45);
    }
    .cz-theme-btn[aria-expanded="true"] i { transform: rotate(-20deg) scale(1.08); }
    .cz-theme-btn:focus-visible { outline: 2px solid #f2c14e; outline-offset: 2px; }

    .cz-header .theme-selector-wrapper--header .theme-selector-panel {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        bottom: auto;
        left: auto;
        width: min(320px, calc(100vw - 24px));
        max-height: calc(100vh - 110px);
        overflow-y: auto;
        display: none;
        transform: none;
        opacity: 1;
        visibility: visible;
        z-index: 1060;
    }
    .cz-header .theme-selector-wrapper--header .theme-selector-panel.show { display: block; }

    /* ---- Light / dark segmented control (both placements) ---- */
    .ts-mode {
        display: flex;
        gap: 4px;
        padding: 4px;
        border-radius: 999px;
        background: rgba(127, 127, 127, .16);
    }
    .ts-mode-btn {
        flex: 1 1 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 6px 10px;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: inherit;
        font-size: .85rem;
        cursor: pointer;
        transition: background-color .2s, color .2s;
    }
    .ts-mode-btn[aria-checked="true"] { background: #b4472f; color: #fff; }
    .ts-mode-btn:focus-visible { outline: 2px solid #f2c14e; outline-offset: 1px; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const roots = Array.from(document.querySelectorAll('[data-ts-root]'));
    if (!roots.length) return;

    const isAuthenticated = @json(auth()->check());
    const DEFAULT_BUNDLE = @json($defaultBundleKey);
    const I18N = {
        apply: @json(__('Áp dụng Theme')),
        applied: @json(__('Đã áp dụng')),
        notSaved: @json(__('Đã áp dụng trên máy này; chưa lưu tài khoản'))
    };

    const storageGet = key => { try { return localStorage.getItem(key); } catch (err) { return null; } };
    const storageSet = (key, value) => { try { localStorage.setItem(key, value); } catch (err) {} };

    /* -------------------------------------------------------------- Panels */
    const pickers = [];

    // Close a panel when clicking anywhere outside its own picker (no stopPropagation, so
    // Bootstrap dropdowns in the header still close when the palette button is clicked).
    document.addEventListener('click', e => {
        pickers.forEach(p => { if (!p.root.contains(e.target)) p.setOpen(false); });
    });

    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        pickers.forEach(p => {
            if (p.isOpen()) { p.setOpen(false); p.toggle.focus(); }
        });
    });

    /* ------------------------------------------- Appearance (light / dark) */
    // Shares the "xq-theme" preference with a header switch (#czThemeToggle) if a page has one.
    const MODE_KEY = 'xq-theme';
    const MODE_COLORS = { dark: '#7a291c', light: '#b4472f' };
    const rootEl = document.documentElement;
    const modeGroups = Array.from(document.querySelectorAll('.ts-mode'));
    const modeBtns = Array.from(document.querySelectorAll('.ts-mode-btn'));

    const currentMode = () => rootEl.getAttribute('data-theme') === 'light' ? 'light' : 'dark';

    function syncMode() {
        const mode = currentMode();
        modeBtns.forEach(btn => {
            const on = btn.dataset.mode === mode;
            btn.setAttribute('aria-checked', on ? 'true' : 'false');
            btn.tabIndex = on ? 0 : -1;
        });
    }

    function setMode(mode) {
        if (mode !== 'light' && mode !== 'dark') return;
        if (mode === currentMode()) return;

        const headerSwitch = document.getElementById('czThemeToggle');
        if (headerSwitch) {
            headerSwitch.click(); // fires "themechange" -> syncMode()
            return;
        }

        rootEl.classList.add('theme-switching');
        setTimeout(() => rootEl.classList.remove('theme-switching'), 450);
        rootEl.setAttribute('data-theme', mode);
        const metaColor = document.querySelector('meta[name="theme-color"]');
        if (metaColor) metaColor.setAttribute('content', MODE_COLORS[mode]);
        storageSet(MODE_KEY, mode);
        document.dispatchEvent(new CustomEvent('themechange', { detail: { theme: mode } }));
    }

    modeBtns.forEach(btn => btn.addEventListener('click', () => setMode(btn.dataset.mode)));

    modeGroups.forEach(group => {
        group.addEventListener('keydown', e => {
            if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(e.key)) return;
            e.preventDefault();
            const next = Array.from(group.querySelectorAll('.ts-mode-btn'))
                .find(b => b.dataset.mode !== currentMode());
            if (next) { setMode(next.dataset.mode); next.focus(); }
        });
    });

    document.addEventListener('themechange', syncMode);
    window.addEventListener('storage', e => {
        if (e.key === MODE_KEY && (e.newValue === 'light' || e.newValue === 'dark')
            && !document.getElementById('czThemeToggle')) {
            rootEl.setAttribute('data-theme', e.newValue);
            syncMode();
        }
    });
    syncMode();

    /* ------------------------------------------ Live board / pieces update */
    // Pages are not guaranteed to define window.updateBoardTheme() (the puzzle page does not),
    // so the selector must not depend on it. Order of work:
    //   1. publish the new theme (window.XQ_THEME + "xqthemechange" event),
    //   2. call window.updateBoardTheme() if the page provides one,
    //   3. otherwise rewrite the board / piece asset URLs already in the DOM.
    const BOARD_RE = /(\/xiangqiboards\/)[^\/."')\s]+/g;
    const PIECES_RE = /(\/xiangqipieces\/)[^\/"')\s]+/g;

    function retargetAssets(theme) {
        const boardRoots = document.querySelectorAll('#ban-co, .board-1ef78, [class*="spare-pieces"]');
        const touched = new Set();

        boardRoots.forEach(root => {
            [root, ...root.querySelectorAll('*')].forEach(el => {
                if (touched.has(el)) return;
                touched.add(el);

                if (el.tagName === 'IMG') {
                    const src = el.getAttribute('src') || '';
                    const next = src.replace(PIECES_RE, '$1' + theme.pieces).replace(BOARD_RE, '$1' + theme.board);
                    if (next !== src) el.setAttribute('src', next);
                }

                const bg = getComputedStyle(el).backgroundImage;
                if (bg && bg !== 'none' && (bg.includes('/xiangqiboards/') || bg.includes('/xiangqipieces/'))) {
                    const next = bg.replace(BOARD_RE, '$1' + theme.board).replace(PIECES_RE, '$1' + theme.pieces);
                    if (next !== bg) el.style.backgroundImage = next;
                }
            });
        });
    }

    let observer = null;
    function watchBoard(theme) {
        // The board library re-renders pieces on resize / flip / move using its own (old) theme,
        // so re-apply ours whenever the DOM changes. Only mismatching URLs are rewritten, so no loop.
        const host = document.getElementById('ban-co');
        if (!host) return;
        if (observer) observer.disconnect();
        let queued = false;
        observer = new MutationObserver(() => {
            if (queued) return;
            queued = true;
            requestAnimationFrame(() => { queued = false; retargetAssets(theme); });
        });
        observer.observe(host, { childList: true, subtree: true, attributes: true, attributeFilter: ['src'] });
    }

    function applyLiveTheme(board, pieces) {
        const theme = { ...(window.XQ_THEME || {}), board, pieces };
        window.XQ_THEME = theme;

        document.dispatchEvent(new CustomEvent('xqthemechange', { detail: theme }));

        if (typeof window.updateBoardTheme === 'function') {
            try { window.updateBoardTheme(); } catch (err) { console.error('updateBoardTheme failed', err); }
        }
        retargetAssets(theme); // also runs when updateBoardTheme exists but does nothing on this page
        watchBoard(theme);
    }

    /* ----------------------------------------------------- One picker */
    function initPicker(root) {
        const toggle = root.querySelector('[data-ts-toggle]');
        const panel = root.querySelector('[data-ts-panel]');
        if (!toggle || !panel) return;

        const bundleBtns = Array.from(root.querySelectorAll('.theme-bundle'));
        const applyBtn = root.querySelector('[data-ts-apply]');
        const themeForm = root.querySelector('[data-ts-form]');

        const picker = {
            root,
            toggle,
            justApplied: false,
            isOpen: () => panel.classList.contains('show'),
            setOpen(open) {
                panel.classList.toggle('show', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
        };
        pickers.push(picker);

        toggle.addEventListener('click', () => {
            const open = !picker.isOpen();
            if (open) pickers.forEach(p => { if (p !== picker) p.setOpen(false); });
            picker.setOpen(open);
        });

        const findBundle = (board, pieces) => {
            const match = bundleBtns.find(b => b.dataset.board === board && b.dataset.pieces === pieces);
            return match ? match.dataset.bundle : null;
        };

        function setActiveBundle(key) {
            bundleBtns.forEach(btn => {
                const on = btn.dataset.bundle === key;
                btn.classList.toggle('active', on);
                btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        }

        const activeBundleBtn = () => bundleBtns.find(b => b.classList.contains('active'));

        function setApplyState(state) {
            if (!applyBtn) return;
            const states = {
                idle:    { cls: 'btn-danger',  html: '<i class="fas fa-check"></i> ' + I18N.apply, disabled: false },
                pending: { cls: 'btn-primary', html: '<i class="fas fa-circle"></i> ' + I18N.apply, disabled: false },
                done:    { cls: 'btn-success', html: '<i class="fas fa-check"></i> ' + I18N.applied, disabled: false },
                unsaved: { cls: 'btn-warning', html: I18N.notSaved, disabled: false },
                saving:  { cls: 'btn-success', html: '<i class="fas fa-check"></i> ' + I18N.applied, disabled: true }
            };
            const s = states[state];
            applyBtn.classList.remove('btn-danger', 'btn-primary', 'btn-success', 'btn-warning', 'btn-info');
            applyBtn.classList.add(s.cls);
            applyBtn.innerHTML = s.html;
            applyBtn.disabled = s.disabled;
        }

        async function saveToAccount() {
            if (!isAuthenticated || !themeForm) return;
            setApplyState('saving');
            try {
                const response = await fetch(themeForm.action, {
                    method: 'POST',
                    body: new FormData(themeForm),
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) throw new Error('Theme save failed');
                setApplyState('done');
            } catch (err) {
                setApplyState('unsaved');
            }
        }

        // Initial state: theme resolved in <head> (common/themeBoot)
        const boot = window.XQ_THEME || {};
        setActiveBundle(findBundle(boot.board, boot.pieces));

        // Another picker on the page applied a theme: mirror it here.
        document.addEventListener('xqthemechange', e => {
            const t = e.detail || {};
            setActiveBundle(findBundle(t.board, t.pieces));
            if (!picker.justApplied) setApplyState('idle');
            picker.justApplied = false;
        });

        bundleBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                setActiveBundle(btn.dataset.bundle);
                setApplyState('pending');
            });
        });

        if (applyBtn) {
            applyBtn.addEventListener('click', async () => {
                const chosen = activeBundleBtn()
                    || bundleBtns.find(b => b.dataset.bundle === DEFAULT_BUNDLE)
                    || bundleBtns[0];
                if (!chosen) return;

                const { board, pieces } = chosen.dataset;

                // Guest-mode fallback / cache
                storageSet('guest_board_theme', board);
                storageSet('guest_pieces_theme', pieces);

                // Keep every hidden input on the page in sync (other partials / the settings page too)
                document.querySelectorAll('#boardTheme, [name="board_theme"]').forEach(i => i.value = board);
                document.querySelectorAll('#piecesTheme, [name="pieces_theme"]').forEach(i => i.value = pieces);

                setActiveBundle(chosen.dataset.bundle);
                picker.justApplied = true;
                applyLiveTheme(board, pieces);
                setApplyState('done');

                await saveToAccount();
            });
        }
    }

    roots.forEach(initPicker);
});
</script>
@endonce
