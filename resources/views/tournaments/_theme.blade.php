{{--
    Tournament pages — themed with the html[data-board-theme] tokens (banco-cozy / wood / gold / floral).
    Every colour below is a var(--xq-*) token from themes.css, so switching the board theme restyles
    all tournament pages with no per-theme CSS here. Included at the top of each tournaments/* view:
        @include('tournaments._theme')
    (Same pattern as capturedPieces.blade.php. You can also paste the <style> block into index_new.css.)
--}}
<style>
    /* ---------- Page heading ---------- */
    .xqt-heading {
        font-family: "Texturina", serif;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--xq-accent);
        text-shadow: 0 2px 6px rgba(var(--xq-shadow-deep-rgb), .85), 0 0 18px rgba(var(--xq-glow-rgb), .25);
    }
    .xqt-heading i { color: var(--xq-primary-light); }
    .xqt-sub { color: rgba(var(--xq-cream-rgb), .72); font-style: italic; }
    .xqt-muted { color: rgba(var(--xq-cream-rgb), .62); }
    .xqt-text { color: rgba(var(--xq-cream-rgb), .88); }
    .xqt-link { color: var(--xq-accent); font-weight: 700; text-decoration: none; }
    .xqt-link:hover { color: var(--xq-accent-hi); text-decoration: none; }

    /* ---------- Panel (lacquer tray) ---------- */
    .xqt-panel {
        position: relative;
        overflow: hidden;
        border-radius: 14px;
        border: 1px solid rgba(var(--xq-accent-rgb), .42);
        background:
            linear-gradient(180deg, rgba(var(--xq-surface-hi-rgb), .94), rgba(var(--xq-surface-deep-rgb), .96));
        box-shadow:
            0 10px 30px rgba(var(--xq-shadow-deep-rgb), .75),
            inset 0 1px 0 rgba(var(--xq-highlight-rgb), .14),
            inset 0 -8px 18px rgba(var(--xq-shadow-rgb), .35);
    }
    .xqt-panel-head {
        padding: .85rem 1.25rem;
        background: linear-gradient(180deg, var(--xq-primary-dark), var(--xq-primary));
        border-bottom: 2px solid var(--xq-accent);
        box-shadow: inset 0 1px 0 rgba(var(--xq-highlight-rgb), .3);
    }
    .xqt-panel-head h4, .xqt-panel-head h5 {
        margin: 0;
        font-family: "Texturina", serif;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--xq-highlight);
        text-shadow: 0 1px 2px rgba(var(--xq-shadow-deep-rgb), .8);
    }
    .xqt-panel-head i { color: var(--xq-accent); }

    /* ---------- Buttons ---------- */
    .xqt-btn-gold {
        background: linear-gradient(180deg, var(--xq-accent-hi), var(--xq-accent-lo));
        color: var(--xq-ink) !important;
        border: 2px solid var(--xq-highlight);
        font-weight: 800;
        border-radius: 10px;
        text-shadow: 0 1px 0 rgba(var(--xq-highlight-rgb), .5);
    }
    .xqt-btn-gold:hover { filter: brightness(1.08); }
    .xqt-btn-ghost {
        background: rgba(var(--xq-surface-deep-rgb), .45);
        color: var(--xq-accent) !important;
        border: 1px solid rgba(var(--xq-accent-rgb), .55);
        border-radius: 10px;
    }
    .xqt-btn-ghost:hover { background: rgba(var(--xq-accent-rgb), .14); color: var(--xq-accent-hi) !important; }
    .xqt-btn-muted {
        background: rgba(var(--xq-wood-rgb), .75);
        color: rgba(var(--xq-cream-rgb), .85) !important;
        border: 1px solid rgba(var(--xq-accent-rgb), .25);
        border-radius: 10px;
        opacity: .9;
    }
    .xqt-btn-danger {
        background: linear-gradient(180deg, rgba(var(--xq-fx-capture-rgb), 1), rgba(var(--xq-fx-capture-rgb), .7));
        color: #fff !important;
        border: 1px solid rgba(var(--xq-highlight-rgb), .7);
        border-radius: 10px;
        font-weight: 700;
    }
    .xqt-btn-warn {
        background: linear-gradient(180deg, var(--xq-ember), rgba(var(--xq-ember-rgb), .7));
        color: var(--xq-ink) !important;
        border: 1px solid var(--xq-highlight);
        border-radius: 10px;
        font-weight: 700;
    }
    .xqt-btn-join {
        background: linear-gradient(180deg, var(--xq-primary-light), var(--xq-primary-dark));
        color: var(--xq-cream) !important;
        border: 1px solid rgba(var(--xq-highlight-rgb), .6);
        border-radius: 10px;
        font-weight: 800;
    }
    .xqt-btn-join:hover { filter: brightness(1.1); }

    /* ---------- Forms (paper fields on a lacquer panel) ---------- */
    .xqt-form label {
        color: var(--xq-accent);
        font-weight: 700;
        letter-spacing: .3px;
    }
    .xqt-req { color: var(--xq-primary-light); }
    .xqt-form .form-control {
        background-color: rgba(var(--xq-paper-rgb), .97) !important;
        color: var(--xq-ink);
        border: 1px solid rgba(var(--xq-accent-rgb), .55) !important;
        border-radius: 10px;
        box-shadow: inset 0 2px 4px rgba(var(--xq-ink-rgb), .15);
    }
    .xqt-form .form-control:focus {
        border-color: var(--xq-accent-hi) !important;
        box-shadow: 0 0 0 .25rem rgba(var(--xq-glow-rgb), .3) !important;
    }
    .xqt-form .form-control-file { color: rgba(var(--xq-cream-rgb), .85); }
    .xqt-form .form-control-file::file-selector-button {
        margin-right: .75rem;
        padding: .35rem .8rem;
        border-radius: 8px;
        border: 1px solid var(--xq-accent);
        background: rgba(var(--xq-accent-rgb), .16);
        color: var(--xq-accent);
        cursor: pointer;
    }
    .xqt-cover-preview {
        max-width: 320px;
        padding: 3px;
        border-radius: 10px;
        border: 2px solid var(--xq-accent);
        background: rgba(var(--xq-surface-deep-rgb), .7);
        box-shadow: 0 4px 14px rgba(var(--xq-shadow-deep-rgb), .6);
    }
    .xqt-cover-preview img { border-radius: 6px; display: block; aspect-ratio: 16/9; object-fit: cover; }

    /* ---------- Alerts / banners ---------- */
    .xqt-alert {
        padding: .85rem 1.1rem;
        border-radius: 10px;
        border-left: 4px solid;
        backdrop-filter: blur(6px);
    }
    .xqt-alert-success { background: rgba(var(--xq-primary-light-rgb), .12); border-color: var(--xq-primary-light); color: var(--xq-cream); }
    .xqt-alert-success i { color: var(--xq-primary-light); }
    .xqt-alert-error { background: rgba(var(--xq-fx-capture-rgb), .15); border-color: rgb(var(--xq-fx-capture-rgb)); color: var(--xq-cream); }
    .xqt-alert-error i { color: rgb(var(--xq-fx-capture-rgb)); }
    .xqt-cta {
        padding: 1.25rem 1.5rem;
        border-radius: 14px;
        border: 1px solid rgba(var(--xq-accent-rgb), .45);
        border-left: 4px solid var(--xq-accent);
        border-right: 4px solid var(--xq-accent);
        background: linear-gradient(90deg, rgba(var(--xq-primary-rgb), .3), rgba(var(--xq-surface-deep-rgb), .75));
        box-shadow: 0 6px 20px rgba(var(--xq-shadow-deep-rgb), .55);
    }

    /* ---------- Status badges ---------- */
    .xqt-badge {
        display: inline-block;
        padding: .28rem .7rem;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 800;
        letter-spacing: .6px;
        text-transform: uppercase;
        border: 1px solid transparent;
        vertical-align: middle;
    }
    .xqt-badge-open { background: var(--xq-primary); color: var(--xq-highlight); border-color: var(--xq-accent); }
    .xqt-badge-live { background: var(--xq-accent); color: var(--xq-ink); border-color: var(--xq-highlight); }
    .xqt-badge-done { background: rgba(var(--xq-wood-rgb), .9); color: rgba(var(--xq-cream-rgb), .85); border-color: rgba(var(--xq-accent-rgb), .3); }
    .xqt-badge-cancelled { background: rgba(var(--xq-fx-capture-rgb), .2); color: var(--xq-cream); border-color: rgb(var(--xq-fx-capture-rgb)); }

    /* ---------- Tournament card (index) ---------- */
    .xqt-card {
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .xqt-card:hover {
        transform: translateY(-4px);
        border-color: var(--xq-accent);
        box-shadow: 0 14px 34px rgba(var(--xq-shadow-deep-rgb), .85), 0 0 22px rgba(var(--xq-glow-rgb), .25);
    }
    .xqt-cover {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        aspect-ratio: 16/9;
        object-fit: cover;
        border-bottom: 1px solid rgba(var(--xq-accent-rgb), .35);
        background-color: rgb(var(--xq-surface-lo-rgb));
        background-image: var(--xq-body-pattern);
        background-size: var(--xq-body-pattern-size);
    }
    .xqt-cover i { color: rgba(var(--xq-accent-rgb), .55); filter: drop-shadow(0 0 10px rgba(var(--xq-glow-rgb), .35)); }
    .xqt-card-title {
        font-family: "Texturina", serif;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: var(--xq-accent);
    }
    .xqt-card-title:hover { color: var(--xq-accent-hi); }
    .xqt-meta { list-style: none; padding: 0; margin: 0; font-size: .85rem; color: rgba(var(--xq-cream-rgb), .7); }
    .xqt-meta li { margin-bottom: .2rem; }
    .xqt-meta i { width: 20px; text-align: center; color: var(--xq-accent-lo); }
    .xqt-meta strong { color: var(--xq-accent-hi); }
    .xqt-empty { padding: 3rem 1rem; text-align: center; }
    .xqt-empty i { color: rgba(var(--xq-accent-rgb), .45); }

    /* ---------- Player table ---------- */
    .xqt-table.table { background: transparent; color: rgba(var(--xq-cream-rgb), .9); margin-bottom: 0; }
    .xqt-table thead th {
        color: var(--xq-accent);
        font-size: .78rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        border-bottom: 2px solid rgba(var(--xq-accent-rgb), .6) !important;
        background: rgba(var(--xq-surface-deep-rgb), .55);
    }
    .xqt-table tbody tr { border-bottom: 1px solid rgba(var(--xq-accent-rgb), .12); }
    .xqt-table tbody tr:hover { background: rgba(var(--xq-accent-rgb), .08); }
    .xqt-elo { color: var(--xq-primary-light); font-weight: 800; }
    .xqt-rank {
        display: inline-grid;
        place-items: center;
        width: 28px; height: 28px;
        border-radius: 32%;
        font-weight: 800;
        font-size: .8rem;
        color: var(--xq-cream);
        background: linear-gradient(145deg, var(--xq-primary-dark), var(--xq-primary));
        box-shadow: inset 0 0 0 1.5px rgba(var(--xq-highlight-rgb), .5);
    }

    /* ---------- Bracket ---------- */
    .xqt-bracket { gap: 2.5rem; overflow-x: auto; padding: 20px 10px; min-height: 400px; }
    .xqt-round { min-width: 260px; }
    .xqt-round-title {
        text-align: center;
        font-family: "Texturina", serif;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--xq-accent-hi);
        margin-bottom: 1.5rem;
    }
    .xqt-match {
        overflow: hidden;
        border-radius: 12px;
        border: 1px solid rgba(var(--xq-accent-rgb), .4);
        background: rgba(var(--xq-surface-deep-rgb), .92);
        box-shadow: 0 4px 14px rgba(var(--xq-shadow-deep-rgb), .6);
    }
    .xqt-side {
        display: flex;
        align-items: center;
        gap: .55rem;
        padding: .55rem .75rem;
        color: rgba(var(--xq-cream-rgb), .88);
    }
    .xqt-side + .xqt-side { border-top: 1px solid rgba(var(--xq-accent-rgb), .15); }
    .xqt-side .xqt-name { flex: 1 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    /* seal dot = side colour, same language as the capture trays (帥 / 將) */
    .xqt-seal {
        flex: none;
        display: grid;
        place-items: center;
        width: 24px; height: 24px;
        border-radius: 32%;
        font-family: "Texturina", "Noto Serif SC", serif;
        font-size: .72rem;
        font-weight: 900;
        color: #fff3da;
        box-shadow: inset 0 0 0 1.5px rgba(255, 226, 170, .65), 0 1px 3px rgba(0, 0, 0, .35);
    }
    .xqt-seal-r { background: linear-gradient(145deg, #d8543b, #8e1f16); }
    .xqt-seal-b { background: linear-gradient(145deg, #55464a, #17100f); }
    .xqt-winner {
        font-weight: 800;
        background: linear-gradient(90deg, rgba(var(--xq-accent-rgb), .22), rgba(var(--xq-accent-rgb), .04));
        box-shadow: inset 3px 0 0 var(--xq-accent);
    }
    .xqt-winner .fa-crown { color: var(--xq-accent); filter: drop-shadow(0 0 5px rgba(var(--xq-glow-rgb), .8)); }
    .xqt-room-link {
        display: block;
        padding: .4rem;
        text-align: center;
        font-size: .85rem;
        font-weight: 700;
        text-decoration: none;
        color: var(--xq-accent-hi);
        background: linear-gradient(180deg, rgba(var(--xq-wood-rgb), .95), rgba(var(--xq-surface-hi-rgb), .95));
        border-top: 1px solid rgba(var(--xq-accent-rgb), .3);
    }
    .xqt-room-link:hover { color: var(--xq-ink); background: var(--xq-accent); text-decoration: none; }

    /* ---------- Misc ---------- */
    .xqt-divider { color: rgba(var(--xq-accent-rgb), .4); }
    .xqt-lock {
        display: inline-flex;
        align-items: center;
        padding: .5rem .75rem;
        border-radius: 12px;
        border: 1px solid rgba(var(--xq-accent-rgb), .45);
        background: rgba(var(--xq-surface-deep-rgb), .8);
    }
</style>
