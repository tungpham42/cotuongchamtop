<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" defer></script>
<div id="kypho-panel" class="kypho-panel xqd-surface">
    <div class="kypho-header xqd-band">
        <h5 class="text-center my-2"><i class="fad fa-list"></i> {{ __("Kỳ phổ") }}</h5>
    </div>
    <div class="kypho-controls text-center mb-2">
        <button id="kypho-prev" type="button" class="btn btn-dark btn-sm mx-1" title="Nước trước">
            <i class="fad fa-step-backward"></i> {{ __("Trước") }}
        </button>
        <button id="kypho-next" type="button" class="btn btn-dark btn-sm mx-1" title="Nước sau">
            <i class="fad fa-step-forward"></i> {{ __("Sau") }}
        </button>
        <button id="kypho-copy" type="button" class="btn btn-danger btn-sm mx-1" title="{{ __("Sao chép kỳ phổ") }}">
            <i class="fad fa-copy"></i> {{ __("Sao chép") }}
        </button>
        <button id="kypho-video" type="button" class="btn btn-danger btn-sm mx-1" title="{{ __("Tải Video (9:16)") }}" disabled>
            <i class="fad fa-video"></i> {{ __("Video") }}
        </button>
    </div>
    <div class="kypho-body">
        <div id="kypho-list" class="kypho-moves" tabindex="0" role="region" aria-label="{{ __('Danh sách nước đi') }}"></div>
    </div>
</div>
<style>
    /* ---- Kỳ phổ: "cuốn sổ ghi nước đi" ----
       Follows <html data-board-theme data-pieces-theme> (full.css: PATTERNS + SURFACES). */
    /* Center the panel on the page, whatever the parent layout is (block, flex or grid) */
    #kypho-panel {
        display: block;
        float: none;
        width: 100%;
        max-width: 100%;
        margin: 10px auto 0 !important;   /* auto left/right = centered */
        align-self: center;               /* if the parent is a flex column */
        justify-self: center;             /* if the parent is a grid */
    }

    #kypho-panel:not(:has(.kypho-move)) {
        display: none;
    }

    .kypho-panel {
        margin: 10px auto 0;
        max-width: 520px;
        padding: 0 0 12px;
        animation: kyphoRise 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    .kypho-header {
        margin-bottom: 10px;
        padding: 10px 12px 12px;
        border-radius: 19px 19px 0 0;
    }
    .kypho-header h5 {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin: 0 !important;
        font-size: 1.05rem;
        letter-spacing: 0.3px;
        color: var(--xq-cream);
        text-shadow: 0 2px 8px rgba(var(--xq-shadow-rgb), 0.8);
    }
    .kypho-header h5 i {
        display: inline-grid;
        place-items: center;
        width: 28px;
        height: 28px;
        margin: 0 !important;
        font-size: 0.8rem;
        border-radius: 50%;
        color: var(--xq-ink);
        text-shadow: none;
        background: linear-gradient(180deg, var(--xq-accent-hi), var(--xq-accent-lo));
        box-shadow: 0 0 14px rgba(var(--xq-glow-rgb), 0.65);
    }

    /* ---- Controls: sizing only, colours and motifs come from the themed .btn ---- */
    .kypho-controls {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 6px;
        margin: 0 12px 10px !important;
    }
    .kypho-panel .kypho-controls .btn {
        margin: 0 !important;
        padding: 0.32rem 0.8rem;
        font-size: 0.8rem;
        line-height: 1.3;
        border-radius: 999px;
        white-space: nowrap;
    }
    .kypho-panel .kypho-controls .btn i {
        margin-right: 4px !important;
    }
    .kypho-controls .btn[disabled],
    .kypho-controls .btn.disabled {
        opacity: 0.4;
        filter: saturate(0.6);
        pointer-events: none;
    }

    /* ---- Move list ---- */
    .kypho-body {
        position: relative;
        margin: 0 12px;
    }
    .kypho-moves {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
        align-content: flex-start;
        box-sizing: border-box;
        /* Three 28px rows, two 6px gaps, padding and border. */
        max-height: 122px;
        overflow-y: auto;
        overscroll-behavior-y: contain;
        scroll-behavior: smooth;
        scrollbar-width: thin;
        scrollbar-color: rgba(var(--xq-accent-rgb), 0.65) transparent;
        padding: 10px;
        border: 1px solid rgba(var(--xq-accent-rgb), 0.22);
        border-radius: 14px;
        /* the page's board pattern, sunk into a darker well */
        background-color: rgba(var(--xq-shadow-rgb), 0.5);
        background-image: var(--xq-body-pattern, none);
        background-size: var(--xq-body-pattern-size, auto);
        background-attachment: local;
        box-shadow: inset 0 3px 10px rgba(var(--xq-shadow-deep-rgb), 0.45);
    }
    .kypho-moves:focus-visible {
        outline: 2px solid var(--xq-accent-hi);
        outline-offset: 2px;
    }

    .kypho-move {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 2px 10px 2px 3px;
        border-radius: 999px;
        border: 1px solid rgba(var(--xq-accent-rgb), 0.22);
        background: rgba(var(--xq-surface-hi-rgb), 0.92);
        font-size: 0.82rem;
        font-weight: 600;
        line-height: 22px;
        height: 28px;
        box-sizing: border-box;
        flex-shrink: 0;
        white-space: nowrap;
        cursor: pointer;
        user-select: none;
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1),
            background 0.2s ease, box-shadow 0.25s ease;
    }
    /* which side moved: the General from the current piece set */
    .kypho-move::before {
        content: "";
        flex: none;
        width: 21px;
        height: 21px;
        background: center / contain no-repeat;
    }
    .kypho-move.red {
        color: var(--xq-accent-hi);
    }
    .kypho-move.red::before {
        background-image: var(--xqd-piece-red);
    }
    .kypho-move.black {
        color: var(--xq-cream);
        border-color: rgba(var(--xq-cream-rgb), 0.18);
    }
    .kypho-move.black::before {
        background-image: var(--xqd-piece-black);
    }
    .kypho-move:hover {
        background: rgba(var(--xq-wood-rgb), 0.95);
        border-color: rgba(var(--xq-accent-rgb), 0.7);
        transform: translateY(-1px);
    }
    .kypho-move-number {
        font-size: 0.7rem;
        font-weight: 700;
        color: rgba(var(--xq-highlight-rgb), 0.7);
        margin-right: 0;
    }
    .kypho-move.kypho-current {
        background: linear-gradient(180deg, var(--xq-accent-hi), var(--xq-accent-lo));
        border-color: rgba(var(--xq-cream-rgb), 0.8);
        color: var(--xq-ink);
        font-weight: 800;
        transform: scale(1.06);
        box-shadow: 0 0 0 3px rgba(var(--xq-accent-rgb), 0.28), 0 4px 14px rgba(var(--xq-glow-rgb), 0.65);
        animation: kyphoGlow 2.2s ease-in-out infinite;
    }
    .kypho-move.kypho-current .kypho-move-number {
        color: rgba(var(--xq-ink-rgb), 0.75);
    }

    @keyframes kyphoRise {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: none; }
    }
    @keyframes kyphoGlow {
        0%, 100% { box-shadow: 0 0 0 3px rgba(var(--xq-accent-rgb), 0.25), 0 4px 12px rgba(var(--xq-glow-rgb), 0.65); }
        50% { box-shadow: 0 0 0 5px rgba(var(--xq-accent-rgb), 0.12), 0 4px 20px rgba(var(--xq-glow-rgb), 0.65); }
    }

    @media (max-width: 575.98px) {
        .kypho-panel {
            padding-bottom: 10px;
            border-radius: 16px;
        }
        .kypho-header {
            border-radius: 15px 15px 0 0;
        }
        .kypho-controls,
        .kypho-body {
            margin-left: 8px !important;
            margin-right: 8px !important;
        }
        .kypho-panel .kypho-controls .btn {
            padding: 0.3rem 0.65rem;
            font-size: 0.76rem;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .kypho-panel,
        .kypho-move.kypho-current {
            animation: none;
        }
        .kypho-moves {
            scroll-behavior: auto;
        }
        .kypho-move,
        .kypho-move:hover,
        .kypho-move.kypho-current {
            transition: none;
            transform: none;
        }
    }
</style>
