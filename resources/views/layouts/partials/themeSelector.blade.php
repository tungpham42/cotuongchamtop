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
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('theme-toggle-btn');
    const panel = document.querySelector('.theme-selector-panel');

    // 1. Establish user context using Blade injection
    const isAuthenticated = {{ auth()->check() ? 'true' : 'false' }};
    const dbBoardTheme = @json(auth()->check() ? (string) auth()->user()->board_theme : '');
    const dbPiecesTheme = @json(auth()->check() ? (string) auth()->user()->pieces_theme : '');

    // Panel visibility (keeps aria-expanded truthful for assistive tech)
    function setPanelOpen(open) {
        panel.classList.toggle('show', open);
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggleBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        setPanelOpen(!panel.classList.contains('show'));
    });

    // Close panel when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.theme-selector-wrapper')) {
            setPanelOpen(false);
        }
    });

    // Escape closes the panel and returns focus to its button
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && panel.classList.contains('show')) {
            setPanelOpen(false);
            toggleBtn.focus();
        }
    });

    // ---- Appearance (Sáng / Tối) -------------------------------------------
    // One preference, shared with the header switch: <html data-theme> + localStorage "xq-theme".
    // When the header switch is on the page we click it (single source of truth: it also animates,
    // updates <meta theme-color> and syncs other tabs). On layouts without a header we do the same ourselves.
    const MODE_KEY = 'xq-theme';
    const rootEl = document.documentElement;
    const modeGroup = document.querySelector('.ts-mode');
    const modeBtns = Array.from(document.querySelectorAll('.ts-mode-btn'));
    const MODE_COLORS = { dark: '#7a291c', light: '#b4472f' };

    const currentMode = () => rootEl.getAttribute('data-theme') === 'light' ? 'light' : 'dark';

    function syncMode() {
        const mode = currentMode();
        modeBtns.forEach(btn => {
            const on = btn.dataset.mode === mode;
            btn.setAttribute('aria-checked', on ? 'true' : 'false');
            btn.tabIndex = on ? 0 : -1; // roving tabindex for the radio group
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
        window.setTimeout(() => rootEl.classList.remove('theme-switching'), 450);
        rootEl.setAttribute('data-theme', mode);
        const metaColor = document.querySelector('meta[name="theme-color"]');
        if (metaColor) metaColor.setAttribute('content', MODE_COLORS[mode]);
        try { localStorage.setItem(MODE_KEY, mode); } catch (err) {}
        document.dispatchEvent(new CustomEvent('themechange', { detail: { theme: mode } }));
    }

    modeBtns.forEach(btn => {
        btn.addEventListener('click', () => setMode(btn.dataset.mode));
    });

    if (modeGroup) {
        modeGroup.addEventListener('keydown', function(e) {
            const keys = ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'];
            if (!keys.includes(e.key)) return;
            e.preventDefault();
            const next = modeBtns.find(b => b.dataset.mode !== currentMode());
            if (next) { setMode(next.dataset.mode); next.focus(); }
        });
    }

    document.addEventListener('themechange', syncMode);
    // Layouts without the header switch still follow other tabs.
    window.addEventListener('storage', function(e) {
        if (e.key === MODE_KEY && (e.newValue === 'light' || e.newValue === 'dark') && !document.getElementById('czThemeToggle')) {
            rootEl.setAttribute('data-theme', e.newValue);
            syncMode();
        }
    });
    syncMode();

    // ---- Theme bundles (board + pieces) -------------------------------------
    // Persistence is unchanged (hidden inputs / user columns / guest localStorage keys),
    // so the backend and theme-manager.js keep working with a board + pieces pair.
    const bundleBtns = Array.from(document.querySelectorAll('.theme-bundle'));
    const DEFAULT_BUNDLE = @json($defaultBundleKey);
    const I18N = {
        apply: @json(__('Áp dụng Theme')),
        applied: @json(__('Đã áp dụng')),
        notSaved: @json(__('Đã áp dụng trên máy này; chưa lưu tài khoản'))
    };

    const storageGet = key => { try { return localStorage.getItem(key); } catch (err) { return null; } };
    const storageSet = (key, value) => { try { localStorage.setItem(key, value); } catch (err) {} };

    // Which bundle matches a board + pieces pair? (null for legacy / mixed pairs)
    function findBundle(board, pieces) {
        const match = bundleBtns.find(b => b.dataset.board === board && b.dataset.pieces === pieces);
        return match ? match.dataset.bundle : null;
    }

    function setActiveBundle(key) {
        bundleBtns.forEach(btn => {
            const on = btn.dataset.bundle === key;
            btn.classList.toggle('active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    const activeBundleBtn = () => bundleBtns.find(b => b.classList.contains('active'));

    // Initial state: DB values for logged-in users, localStorage for guests
    let currentBoardTheme = '';
    let currentPiecesTheme = '';
    if (isAuthenticated && dbBoardTheme) {
        currentBoardTheme = dbBoardTheme;
        currentPiecesTheme = dbPiecesTheme;
    } else {
        currentBoardTheme = storageGet('guest_board_theme') || '';
        currentPiecesTheme = storageGet('guest_pieces_theme') || '';
    }
    setActiveBundle(findBundle(currentBoardTheme, currentPiecesTheme));

    const applyBtn = document.getElementById('apply-theme-btn');

    bundleBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            setActiveBundle(this.dataset.bundle);
            if (applyBtn) {
                applyBtn.disabled = false;
                applyBtn.classList.remove('btn-danger', 'btn-success', 'btn-warning', 'btn-info');
                applyBtn.classList.add('btn-primary');
                applyBtn.innerHTML = '<i class="fas fa-circle"></i> ' + I18N.apply;
            }
        });
    });

    if (applyBtn) {
        applyBtn.addEventListener('click', async function() {
            const chosen = activeBundleBtn() || bundleBtns.find(b => b.dataset.bundle === DEFAULT_BUNDLE) || bundleBtns[0];
            if (!chosen) return;
            const selectedBoardTheme = chosen.dataset.board;
            const selectedPiecesTheme = chosen.dataset.pieces;

            // Always save to localStorage as a guest-mode fallback / cache
            storageSet('guest_board_theme', selectedBoardTheme);
            storageSet('guest_pieces_theme', selectedPiecesTheme);

            // Change only visual assets; keep the live board, game and timers intact.
            document.querySelectorAll('#boardTheme').forEach(input => input.value = selectedBoardTheme);
            document.querySelectorAll('#piecesTheme').forEach(input => input.value = selectedPiecesTheme);
            if (typeof window.updateBoardTheme === 'function') window.updateBoardTheme();
            setActiveBundle(chosen.dataset.bundle);

            this.classList.remove('btn-danger', 'btn-primary', 'btn-warning', 'btn-info');
            this.classList.add('btn-success');
            this.innerHTML = '<i class="fas fa-check"></i> ' + I18N.applied;

            const themeForm = document.getElementById('theme-apply-form');
            if (isAuthenticated && themeForm) {
                this.disabled = true;
                try {
                    const response = await fetch(themeForm.action, {
                        method: 'POST',
                        body: new FormData(themeForm),
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!response.ok) throw new Error('Theme save failed');
                } catch (error) {
                    this.classList.remove('btn-success');
                    this.classList.add('btn-warning');
                    this.innerHTML = I18N.notSaved;
                } finally {
                    this.disabled = false;
                }
            }
        });
    }
});
</script>
