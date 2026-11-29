@php
    $themeBundles = config('xq_themes.bundles', []);
    $defaultBundleKey = config('xq_themes.default', 'default');
    $defaultBundle = $themeBundles[$defaultBundleKey] ?? reset($themeBundles);
@endphp
<div class="theme-selector-wrapper mt-2">
    <div class="theme-selector-panel" id="theme-selector-panel" role="dialog" aria-label="{{ __("Đổi giao diện") }}">
        {{-- Appearance: dark / light. Shares the "xq-theme" preference with the header switch. --}}
        <div class="theme-section">
            <h6 class="theme-title">
                <i class="fas fa-adjust"></i> {{ __("Đổi giao diện") }}
            </h6>
            <div class="ts-mode" role="radiogroup" aria-label="{{ __("Đổi giao diện") }}">
                <span class="ts-mode-thumb" aria-hidden="true"></span>
                <button type="button" class="ts-mode-btn" data-mode="light" role="radio" aria-checked="false"
                        title="{{ __("Chuyển sang giao diện sáng") }}">
                    <i class="fas fa-sun" aria-hidden="true"></i> <span>{{ __("Sáng") }}</span>
                </button>
                <button type="button" class="ts-mode-btn" data-mode="dark" role="radio" aria-checked="true"
                        title="{{ __("Chuyển sang giao diện tối") }}">
                    <i class="fas fa-moon" aria-hidden="true"></i> <span>{{ __("Tối") }}</span>
                </button>
            </div>
        </div>

        {{-- Themes are bundles: one board + one piece set, applied together (config/xq_themes.php). --}}
        <div class="theme-section">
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
                <button type="button" class="btn btn-danger btn-sm px-4" id="apply-theme-btn">
                    <i class="fas fa-check"></i> {{ __("Áp dụng Theme") }}
                </button>
            </div>
        </div>
    </div>

    <button type="button" class="theme-toggle-btn btn btn-dark" id="theme-toggle-btn"
            aria-haspopup="dialog" aria-expanded="false" aria-controls="theme-selector-panel">
        <i class="fas fa-palette"></i>
        <span class="theme-toggle-text">{{ __("Tùy chỉnh") }}</span>
    </button>
    @auth
        <form id="theme-apply-form" method="POST" action="{{ localized_url('change.ui') }}" style="display: none;">
            @csrf
            <input type="hidden" name="board_theme" id="boardTheme" value="{{ auth()->user()->board_theme ?: $defaultBundle['board'] }}">
            <input type="hidden" name="pieces_theme" id="piecesTheme" value="{{ auth()->user()->pieces_theme ?: $defaultBundle['pieces'] }}">
        </form>
    @endauth
</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('theme-toggle-btn');
    const panel = document.getElementById('theme-selector-panel');
    if (!toggleBtn || !panel) return;

    const isAuthenticated = @json(auth()->check());
    const DEFAULT_BUNDLE = @json($defaultBundleKey);
    const I18N = {
        apply: @json(__('Áp dụng Theme')),
        applied: @json(__('Đã áp dụng')),
        notSaved: @json(__('Đã áp dụng trên máy này; chưa lưu tài khoản'))
    };

    const storageGet = key => { try { return localStorage.getItem(key); } catch (err) { return null; } };
    const storageSet = (key, value) => { try { localStorage.setItem(key, value); } catch (err) {} };

    /* ---------------------------------------------------------------- Panel */
    function setPanelOpen(open) {
        panel.classList.toggle('show', open);
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggleBtn.addEventListener('click', e => {
        e.stopPropagation();
        setPanelOpen(!panel.classList.contains('show'));
    });

    document.addEventListener('click', e => {
        if (!e.target.closest('.theme-selector-wrapper')) setPanelOpen(false);
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && panel.classList.contains('show')) {
            setPanelOpen(false);
            toggleBtn.focus();
        }
    });

    /* ------------------------------------------- Appearance (light / dark) */
    // Shares the "xq-theme" preference with the header switch (#czThemeToggle).
    const MODE_KEY = 'xq-theme';
    const MODE_COLORS = { dark: '#7a291c', light: '#b4472f' };
    const rootEl = document.documentElement;
    const modeGroup = document.querySelector('.ts-mode');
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

    if (modeGroup) {
        modeGroup.addEventListener('keydown', e => {
            if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(e.key)) return;
            e.preventDefault();
            const next = modeBtns.find(b => b.dataset.mode !== currentMode());
            if (next) { setMode(next.dataset.mode); next.focus(); }
        });
    }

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
        const roots = document.querySelectorAll('#ban-co, .board-1ef78, [class*="spare-pieces"]');
        const touched = new Set();

        roots.forEach(root => {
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

    /* --------------------------------------------------- Theme bundles */
    const bundleBtns = Array.from(document.querySelectorAll('.theme-bundle'));
    const applyBtn = document.getElementById('apply-theme-btn');
    const themeForm = document.getElementById('theme-apply-form');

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

            // Keep every hidden input in sync (ids may be duplicated across partials)
            document.querySelectorAll('#boardTheme, [name="board_theme"]').forEach(i => i.value = board);
            document.querySelectorAll('#piecesTheme, [name="pieces_theme"]').forEach(i => i.value = pieces);

            setActiveBundle(chosen.dataset.bundle);
            applyLiveTheme(board, pieces);
            setApplyState('done');

            await saveToAccount();
        });
    }
});
</script>
