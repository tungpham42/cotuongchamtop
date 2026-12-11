{{--
    Lobby room list. Colours come from the --xq-* tokens of <html data-board-theme> /
    data-pieces-theme, and the medallions use the real pieces of the current set.
    Everything is scoped to .xq-lobby: other pages reuse .room-code / .room-action.
    remaining.deferred.css loads after this block, hence the extra specificity and !important.
--}}
<style>
    .xq-lobby {
        --lb-accent: var(--xq-accent, #f2c14e);
        --lb-accent-rgb: var(--xq-accent-rgb, 242, 193, 78);
        --lb-accent-hi: var(--xq-accent-hi, #ffe3a0);
        --lb-glow-rgb: var(--xq-glow-rgb, 255, 176, 80);
        --lb-cream: var(--xq-cream, #fff4de);
        --lb-cream-rgb: var(--xq-cream-rgb, 255, 244, 222);
        --lb-hi-rgb: var(--xq-surface-hi-rgb, 58, 32, 22);
        --lb-surface-rgb: var(--xq-surface-rgb, 40, 22, 16);
        --lb-deep-rgb: var(--xq-surface-deep-rgb, 22, 12, 9);
        --lb-primary: var(--xq-primary, #b4472f);
        --lb-primary-lt: var(--xq-primary-light, #ee7a5f);
        --lb-primary-rgb: var(--xq-primary-rgb, 180, 71, 47);
        --lb-crimson: var(--xq-crimson, #6e1f14);
        --lb-rk: url("{{ asset('img/xiangqipieces/cozy/rK.svg') }}");
        --lb-bk: url("{{ asset('img/xiangqipieces/cozy/bK.svg') }}");
        --lb-rn: url("{{ asset('img/xiangqipieces/cozy/rN.svg') }}");
        --lb-rr: url("{{ asset('img/xiangqipieces/cozy/rR.svg') }}");
    }
    @foreach (collect(config('xq_themes.bundles', []))->pluck('pieces')->unique() as $set)
    html[data-pieces-theme="{{ $set }}"] .xq-lobby {
        --lb-rk: url("{{ asset("img/xiangqipieces/$set/rK.svg") }}");
        --lb-bk: url("{{ asset("img/xiangqipieces/$set/bK.svg") }}");
        --lb-rn: url("{{ asset("img/xiangqipieces/$set/rN.svg") }}");
        --lb-rr: url("{{ asset("img/xiangqipieces/$set/rR.svg") }}");
    }
    @endforeach

    /* ---------- hero ---------- */
    .xq-lobby .xq-hero {
        position: relative; display: flex; align-items: center; justify-content: center;
        margin: 1.25rem 0 1rem; padding: 1.25rem 1rem; border-radius: 22px;
        border: 1px solid rgba(var(--lb-accent-rgb), .55);
        background:
            radial-gradient(60% 130% at 50% 0%, rgba(var(--lb-glow-rgb), .24), transparent 70%),
            repeating-linear-gradient(90deg, rgba(var(--lb-accent-rgb), .07) 0 1px, transparent 1px 44px),
            repeating-linear-gradient(0deg, rgba(var(--lb-accent-rgb), .07) 0 1px, transparent 1px 44px),
            linear-gradient(160deg, rgb(var(--lb-hi-rgb)), rgb(var(--lb-deep-rgb)));
        box-shadow: 0 18px 40px rgba(0, 0, 0, .45), inset 0 1px 0 rgba(var(--lb-cream-rgb), .14);
    }
    .xq-lobby .xq-hero-body { flex: 1; text-align: center; min-width: 0; }
    .xq-lobby .xq-hero-title {
        margin: 0 0 .75rem; font-family: Fraunces, Georgia, serif; font-weight: 800;
        font-size: clamp(1.9rem, 5vw, 3rem); color: var(--lb-accent-hi) !important;
        text-shadow: 0 2px 0 rgba(0, 0, 0, .55), 0 0 26px rgba(var(--lb-glow-rgb), .55);
    }
    .xq-lobby .xq-hero-piece {
        flex: 0 0 auto; width: clamp(52px, 10vw, 100px); aspect-ratio: 1;
        background: center / contain no-repeat;
        filter: var(--xq-piece-filter, none) drop-shadow(0 10px 10px rgba(0, 0, 0, .55));
        animation: xqFloat 5s ease-in-out infinite;
    }
    .xq-lobby .xq-hero-piece--r { background-image: var(--lb-rk); rotate: -8deg; }
    .xq-lobby .xq-hero-piece--b { background-image: var(--lb-bk); rotate: 8deg; animation-delay: -2.5s; }
    @keyframes xqFloat { 50% { transform: translateY(-7px); } }
    @media (max-width: 575.98px) { .xq-lobby .xq-hero-piece { display: none; } }
    .xq-lobby .xq-cta {
        border-radius: 999px; padding: .65rem 1.6rem; font-weight: 800;
        color: #fff !important; border: 1px solid var(--lb-accent) !important;
        background: linear-gradient(180deg, var(--lb-primary-lt), var(--lb-primary) 55%, var(--lb-crimson)) !important;
        box-shadow: 0 6px 20px rgba(var(--lb-primary-rgb), .55), inset 0 1px 0 rgba(255, 255, 255, .3);
        text-shadow: 0 1px 2px rgba(0, 0, 0, .55);
    }
    .xq-lobby .xq-cta:hover, .xq-lobby .xq-cta:focus { filter: brightness(1.12); }

    /* ---------- jump bar ---------- */
    .xq-lobby .xq-jump { display: flex; gap: .6rem; margin-bottom: 1.25rem; }
    .xq-lobby .xq-jump-link {
        flex: 1; display: flex; align-items: center; justify-content: center; gap: .55rem;
        padding: .7rem .5rem; border-radius: 14px; text-decoration: none; font-weight: 700;
        color: var(--lb-cream) !important;
        border: 1px solid rgba(var(--lb-accent-rgb), .35);
        background: linear-gradient(160deg, rgb(var(--lb-hi-rgb)), rgb(var(--lb-deep-rgb)));
        transition: transform .2s, border-color .2s, box-shadow .2s;
    }
    .xq-lobby .xq-jump-link:hover, .xq-lobby .xq-jump-link:focus {
        transform: translateY(-3px); border-color: var(--lb-accent);
        box-shadow: 0 10px 22px rgba(var(--lb-glow-rgb), .3);
    }
    .xq-lobby .xq-jump-link > i { color: var(--lb-accent); }
    .xq-lobby .xq-count {
        min-width: 1.9em; padding: .05em .55em; border-radius: 999px; font-size: .85rem;
        background: var(--lb-accent); color: rgb(var(--lb-deep-rgb));
        font-variant-numeric: tabular-nums;
    }
    @media (max-width: 575.98px) {
        .xq-lobby .xq-jump-link { flex-direction: column; gap: .25rem; font-size: .75rem; line-height: 1.2; text-align: center; }
    }

    /* ---------- panels ---------- */
    .xq-lobby .room-list-card {
        scroll-margin-top: 90px; border-radius: 20px; overflow: hidden;
        border: 1px solid rgba(var(--lb-accent-rgb), .45) !important;
        background: linear-gradient(180deg, rgb(var(--lb-surface-rgb)), rgb(var(--lb-deep-rgb))) !important;
        box-shadow: 0 16px 36px rgba(0, 0, 0, .45) !important;
        color: var(--lb-cream);
        --lb-emblem: var(--lb-rn);
    }
    .xq-lobby .xq-panel--private { --lb-emblem: var(--lb-rr); }
    .xq-lobby .xq-panel--auth { --lb-emblem: var(--lb-rk); }
    .xq-lobby .room-list-card > .card-header {
        padding: .8rem 1rem; border-bottom: 2px solid rgba(var(--lb-accent-rgb), .6);
        background: linear-gradient(100deg, rgba(var(--lb-primary-rgb), .55), rgba(var(--lb-hi-rgb), .9) 55%, rgb(var(--lb-surface-rgb))) !important;
    }
    .xq-lobby .xq-panel-title {
        display: flex; align-items: center; gap: .75rem;
        font-size: 1.25rem; font-weight: 800; color: var(--lb-accent-hi) !important;
    }
    .xq-lobby .xq-emblem {
        position: relative; flex: 0 0 auto; width: 46px; height: 46px;
        background: var(--lb-emblem) center / contain no-repeat;
        filter: var(--xq-piece-filter, none);
    }
    .xq-lobby .xq-emblem i {
        position: absolute; right: -5px; bottom: -3px; width: 21px; height: 21px; border-radius: 50%;
        display: grid; place-items: center; font-size: .65rem;
        background: var(--lb-accent); color: rgb(var(--lb-deep-rgb));
    }

    /* ---------- variant switch ---------- */
    .xq-lobby .room-variant-switch {
        padding: 3px; border-radius: 999px; background: rgba(0, 0, 0, .38);
        border: 1px solid rgba(var(--lb-accent-rgb), .35);
    }
    .xq-lobby .room-variant-switch > .btn {
        border: 0 !important; border-radius: 999px !important; padding: .35rem .9rem; font-weight: 700;
        background: transparent !important; color: var(--lb-cream) !important; box-shadow: none;
    }
    .xq-lobby .room-variant-switch > .btn.active {
        background: linear-gradient(180deg, var(--lb-accent-hi), var(--lb-accent)) !important;
        color: rgb(var(--lb-deep-rgb)) !important;
        box-shadow: 0 2px 10px rgba(var(--lb-glow-rgb), .5);
    }

    /* ---------- DataTables chrome ---------- */
    .xq-lobby .dataTables_wrapper { padding: .75rem .75rem .85rem; background: transparent !important; color: var(--lb-cream); border: 0 !important; border-radius: 0; box-shadow: none !important; margin: 0; }
    .xq-lobby .dataTables_wrapper label,
    .xq-lobby .dataTables_wrapper .dataTables_info { color: rgba(var(--lb-cream-rgb), .75) !important; font-size: .85rem; }
    .xq-lobby .dataTables_wrapper input,
    .xq-lobby .dataTables_wrapper select {
        border-radius: 999px; color: var(--lb-cream) !important;
        background-color: rgba(0, 0, 0, .35) !important;
        border: 1px solid rgba(var(--lb-accent-rgb), .35) !important;
    }
    .xq-lobby .dataTables_wrapper select option { background: rgb(var(--lb-deep-rgb)); }
    .xq-lobby .dataTables_wrapper input:focus,
    .xq-lobby .dataTables_wrapper select:focus { border-color: var(--lb-accent) !important; box-shadow: 0 0 0 .2rem rgba(var(--lb-accent-rgb), .25) !important; }
    .xq-lobby .page-item .page-link {
        margin: 0 2px; border-radius: 999px !important; color: var(--lb-cream) !important;
        background: rgba(0, 0, 0, .3) !important; border: 1px solid rgba(var(--lb-accent-rgb), .3) !important;
    }
    .xq-lobby .page-item.active .page-link { background: var(--lb-accent) !important; color: rgb(var(--lb-deep-rgb)) !important; font-weight: 800; }
    .xq-lobby .page-item.disabled .page-link { opacity: .4; }

    /* ---------- rows ---------- */
    .xq-lobby table.room-table { border-collapse: separate !important; border-spacing: 0 7px !important; color: var(--lb-cream); }
    .xq-lobby table.room-table thead th {
        border: 0 !important; padding: .2rem .5rem; background: transparent !important;
        color: rgba(var(--lb-cream-rgb), .65) !important; font-size: .7rem; letter-spacing: .08em;
        text-transform: uppercase; text-shadow: none;
    }
    .xq-lobby table.room-table tbody tr { background: transparent !important; box-shadow: none !important; }
    .xq-lobby table.room-table tbody td {
        vertical-align: middle; padding: .6rem .5rem;
        background: rgba(var(--lb-cream-rgb), .055);
        border: solid rgba(var(--lb-accent-rgb), .18) !important; border-width: 1px 0 !important;
        transition: background .2s, border-color .2s;
    }
    .xq-lobby table.room-table tbody td:first-child { border-left-width: 1px !important; border-radius: 14px 0 0 14px; }
    .xq-lobby table.room-table tbody td:last-child { border-right-width: 1px !important; border-radius: 0 14px 14px 0; }
    .xq-lobby table.room-table tbody tr:hover td {
        background: rgba(var(--lb-accent-rgb), .14); border-color: rgba(var(--lb-accent-rgb), .7) !important;
    }

    /* room name + side-to-move medallion */
    .xq-lobby table.room-table td.room-code { text-align: left !important; white-space: nowrap; }
    .xq-lobby td.room-code > a { display: inline-flex; align-items: center; gap: .6rem; vertical-align: middle; text-decoration: none !important; opacity: 1 !important; font-family: inherit; }
    .xq-lobby table.table.room-table:not(#_) td.room-code .xq-room-name {
        display: inline-block; max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
        padding: 0; border: 0; background: none !important; color: var(--lb-cream); font-family: inherit; font-weight: 700; font-size: .98rem;
    }
    .xq-lobby table.table.room-table:not(#_) td.room-code .xq-medal,
    .xq-lobby table.table.room-table:not(#_) td.room-code .xq-coup-tag { overflow: visible; padding: 0; }
    .xq-lobby table.table.room-table:not(#_) td.room-code .xq-medal {
        flex: 0 0 auto; width: 38px; height: 38px; max-width: none; border: 0; border-radius: 50%;
        background: var(--lb-rk) center / contain no-repeat !important;
        filter: var(--xq-piece-filter, none) drop-shadow(0 3px 4px rgba(0, 0, 0, .5));
        transition: transform .35s;
    }
    .xq-lobby table.table.room-table:not(#_) td.room-code .xq-medal--b { background-image: var(--lb-bk) !important; }
    .xq-lobby tr:hover td.room-code .xq-medal { transform: rotate(-14deg) scale(1.12); }
    .xq-lobby table.table.room-table:not(#_) td.room-code .xq-coup-tag {
        display: inline-grid; place-items: center; width: 19px; height: 19px; border: 0; border-radius: 50%;
        background: var(--lb-accent) !important; color: rgb(var(--lb-deep-rgb)); font-size: .65rem;
    }
    .xq-lobby td.room-code .xq-state { color: var(--lb-accent) !important; }

    /* turn + result pills */
    .xq-lobby .room-table .badge-status {
        border-radius: 999px; padding: .35rem .75rem; border: 1px solid rgba(var(--lb-accent-rgb), .45);
        box-shadow: none; color: var(--lb-cream); background: rgba(0, 0, 0, .3);
    }
    .xq-lobby .room-table .xq-turn { padding-left: .3rem; }
    .xq-lobby .xq-turn-piece { width: 22px; height: 22px; background: var(--lb-rk) center / contain no-repeat; filter: var(--xq-piece-filter, none); }
    .xq-lobby .xq-turn--b .xq-turn-piece { background-image: var(--lb-bk); }
    .xq-lobby .room-table .xq-turn--r,
    .xq-lobby .room-table .xq-res--red { background: linear-gradient(180deg, #a3271d, #6a100d); border-color: var(--lb-accent); color: #fff3df; }
    .xq-lobby .room-table .xq-turn--b,
    .xq-lobby .room-table .xq-res--black { background: linear-gradient(180deg, #30343f, #121419); color: #f4efe4; }
    .xq-lobby .room-table .xq-res--idle { border-style: dashed; color: rgba(var(--lb-cream-rgb), .75); }
    .xq-lobby .room-table .xq-res--live { background: rgba(34, 160, 95, .2); border-color: #3ecf82; color: #b8f5d2; }
    .xq-lobby .xq-res--live i { color: #4ade80; font-size: .5rem; animation: xqBlink 1.4s ease-in-out infinite; }
    @keyframes xqBlink { 50% { opacity: .25; } }

    /* actions: one loud "play", quiet "watch" and "preview" */
    .xq-lobby table.room-table td.room-action { white-space: nowrap; }
    .xq-lobby .room-action .btn {
        border-radius: 999px !important; padding: .38rem .8rem; font-weight: 700; font-size: .82rem; vertical-align: middle;
    }
    .xq-lobby .room-action .btn.xq-act { min-width: 100px; border: 1px solid var(--lb-accent) !important; color: #fff !important; }
    .xq-lobby .room-action .btn.xq-act--red {
        background: linear-gradient(180deg, var(--lb-primary-lt), var(--lb-primary) 60%, var(--lb-crimson)) !important;
        box-shadow: 0 3px 12px rgba(var(--lb-primary-rgb), .55);
    }
    .xq-lobby .room-action .btn.xq-act--black { background: linear-gradient(180deg, #474c5a, #14161c) !important; box-shadow: 0 3px 12px rgba(0, 0, 0, .5); }
    .xq-lobby .room-action .btn.xq-act--muted,
    .xq-lobby .room-action .btn.xq-act--done {
        background: rgba(0, 0, 0, .3) !important; border-color: rgba(var(--lb-cream-rgb), .25) !important;
        color: rgba(var(--lb-cream-rgb), .7) !important; box-shadow: none; animation: none;
    }
    .xq-lobby .room-action a.btn.xq-act--done[href="javascript:void(0);"] { cursor: not-allowed !important; }
    .xq-lobby .room-action .btn.watch-btn.btn,
    .xq-lobby .room-action .btn.previewBtn.xq-eye {
        background: transparent !important; border: 1px solid rgba(var(--lb-accent-rgb), .55) !important;
        color: var(--lb-accent-hi) !important; box-shadow: none !important;
    }
    .xq-lobby .room-action .btn.watch-btn.btn:hover,
    .xq-lobby .room-action .btn.previewBtn.xq-eye:hover {
        background: var(--lb-accent) !important; border-color: var(--lb-accent) !important; color: rgb(var(--lb-deep-rgb)) !important;
    }
    .xq-lobby .room-action .btn.previewBtn i { color: inherit !important; }

    .xq-lobby .xq-time { display: inline-block; line-height: 1.25; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .xq-lobby .xq-time b { display: block; font-size: .85rem; font-weight: 700; }
    .xq-lobby .xq-time small { color: rgba(var(--lb-cream-rgb), .6); }

    /* empty list */
    .xq-lobby table.room-table tbody td.dataTables_empty {
        padding: 1.5rem 1rem !important; border: 1px dashed rgba(var(--lb-accent-rgb), .35) !important;
        border-radius: 14px; color: rgba(var(--lb-cream-rgb), .75); text-align: center;
    }
    .xq-lobby td.dataTables_empty::before {
        content: ""; display: block; width: 54px; height: 54px; margin: 0 auto .5rem; opacity: .5;
        background: var(--lb-rk) center / contain no-repeat;
    }

    /* ---------- below xl every row becomes a card, so nothing is hidden ---------- */
    @media (max-width: 1199.98px) {
        .xq-lobby table.room-table,
        .xq-lobby table.room-table tbody { display: block; width: 100% !important; }
        .xq-lobby table.room-table thead { display: none; }
        .xq-lobby table.room-table tbody tr {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem;
            margin-bottom: .65rem; padding: .75rem; border-radius: 16px;
            background: rgba(var(--lb-cream-rgb), .055) !important;
            border: 1px solid rgba(var(--lb-accent-rgb), .25);
        }
        .xq-lobby table.room-table tbody tr td {
            display: block; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important;
        }
        .xq-lobby table.room-table tbody td.room-code { flex: 1 0 100%; display: flex; align-items: center; justify-content: space-between; }
        .xq-lobby table.table.room-table:not(#_) td.room-code .xq-room-name { max-width: 52vw; }
        .xq-lobby table.room-table tbody td.room-action { order: 3; flex: 1 0 100%; display: flex; gap: .4rem; }
        .xq-lobby .room-action .btn { flex: 1 1 auto; margin: 0 !important; padding: .55rem .4rem; }
        .xq-lobby table.room-table tbody td.room-time { order: 4; flex: 1 0 100%; text-align: right; }
        .xq-lobby .xq-time b, .xq-lobby .xq-time small { display: inline; margin-left: .35rem; font-size: .72rem; }
        .xq-lobby table.room-table tbody td.dataTables_empty { flex: 1 0 100%; box-sizing: border-box; min-width: 0; white-space: normal; }
        .xq-lobby table.room-table tbody tr:only-child:has(.dataTables_empty) { background: none !important; border: 0; padding: 0; }
        .xq-lobby table.room-table tbody tr td.dataTables_empty { border: 1px dashed rgba(var(--lb-accent-rgb), .35) !important; border-radius: 14px !important; padding: 1.5rem 1rem !important; }
    }

    @media (min-width: 768px) and (max-width: 1199.98px) {
        .xq-lobby table.room-table tbody:not(:has(.dataTables_empty)) { display: grid; grid-template-columns: 1fr 1fr; column-gap: .65rem; }
        .xq-lobby table.table.room-table:not(#_) td.room-code .xq-room-name { max-width: 220px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .xq-lobby *, .xq-lobby .xq-hero-piece { animation: none !important; transition: none !important; }
    }
</style>
