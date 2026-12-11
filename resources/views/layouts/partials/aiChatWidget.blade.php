<style>
    /* ==========================================================================
       AI COACH WIDGET — a small board of its own
       Follows <html data-board-theme data-pieces-theme> (tokens: common/criticalCSS).
         data-board-theme  -> frame, surfaces, pattern, aura ring, accent text
         data-pieces-theme -> accent (rims, glows) and everything that is a "piece":
                              real piece art (launcher, avatars, thinking dots) and
                              the two disc faces. You speak as Red, the coach as Black.
       The two attributes can be mixed freely, so piece colours never depend on the board.
       Everything is scoped to #ai-coach-widget (no clash with site .btn/.card).
       ========================================================================== */
    #ai-coach-widget {
        /* ---- piece faces (cozy is the fallback; other sets override below) ---- */
        --aic-red-face: radial-gradient(130% 150% at 30% 0%, #d9694c 0%, #a83c28 55%, #7a2315 100%);
        --aic-red-ink: #fff1d6;
        --aic-red-rim: #ffc861;
        --aic-black-face: radial-gradient(130% 150% at 30% 0%, #4d352a 0%, #2f1c15 55%, #1c0f0a 100%);
        --aic-black-ink: #fbeed3;
        --aic-black-mark: #ffc861;
        --aic-black-rim: #b9742a;
        /* ---- piece art ---- */
@foreach (['rK', 'rN', 'rP', 'rC', 'bK'] as $piece)
        --aic-{{ strtolower($piece[0]) }}-{{ strtolower($piece[1]) }}: url("{{ asset("img/xiangqipieces/cozy/$piece.svg") }}");
@endforeach
        --aic-piece-filter: var(--xq-piece-filter, drop-shadow(0 2px 3px rgba(var(--xq-shadow-rgb), 0.55)));
        /* ---- metal (VIP tag, badge, send, gold button) ---- */
        --aic-metal: linear-gradient(135deg,
            rgba(var(--xq-highlight-rgb), 0.92) 0%,
            rgba(var(--xq-accent-rgb), 0.9) 52%,
            rgba(var(--xq-accent-lo-rgb), 0.9) 100%);
        --aic-metal-ink: var(--xq-fx-deep);
        /* ---- text ---- */
        --aic-gold: var(--xq-accent);
        --aic-gold-soft: var(--xq-highlight);
        --aic-text: var(--xq-highlight);
        --aic-text-soft: rgba(var(--xq-highlight-rgb), 0.82);
        /* ---- glass ---- */
        --aic-glass: rgba(var(--xq-surface-rgb), 0.74);
        --aic-glass-solid: rgba(var(--xq-surface-rgb), 0.97);
        --aic-blur: blur(20px) saturate(140%);
        --aic-line: rgba(var(--xq-accent-rgb), 0.22);
        --aic-rim: rgba(var(--xq-accent-rgb), 0.45);
        --aic-edge: rgba(var(--xq-cream-rgb), 0.55);
        --aic-gloss: linear-gradient(180deg,
            rgba(var(--xq-highlight-rgb), 0.2) 0%,
            rgba(var(--xq-highlight-rgb), 0.05) 48%,
            transparent 52%);
        --aic-gloss-hard: linear-gradient(180deg,
            rgba(var(--xq-cream-rgb), 0.6) 0%,
            rgba(var(--xq-cream-rgb), 0.08) 50%,
            transparent 52%);
        --aic-glow: rgba(var(--xq-fx-glow-rgb), 0.38);
        --aic-glow-strong: rgba(var(--xq-fx-glow-rgb), 0.62);
        --aic-drop: rgba(var(--xq-shadow-rgb), 0.5);
        --aic-drop-strong: rgba(var(--xq-shadow-rgb), 0.65);
        --aic-ease: cubic-bezier(0.34, 1.56, 0.64, 1);

        /* Bottom-left: keeps clear of the Zalo / online counter / to-top stack on the right */
        position: fixed;
        bottom: 25px;
        left: 25px;
        z-index: 100001;
        font-family: "Plus Jakarta Sans", "Noto Sans JP", "Noto Sans KR", "Noto Sans SC", sans-serif;
    }

    /* ---- one block per piece set in config/xq_themes.php ---- */
@foreach (collect(config('xq_themes.bundles', []))->pluck('pieces')->unique() as $set)
    html[data-pieces-theme="{{ $set }}"] #ai-coach-widget {
@foreach (['rK', 'rN', 'rP', 'rC', 'bK'] as $piece)
        --aic-{{ strtolower($piece[0]) }}-{{ strtolower($piece[1]) }}: url("{{ asset("img/xiangqipieces/$set/$piece.svg") }}");
@endforeach
    }
@endforeach
    html[data-pieces-theme="floral"] #ai-coach-widget {
        --aic-red-face: radial-gradient(130% 150% at 30% 0%, #ffffff 0%, #fffaf3 55%, #ffeede 100%);
        --aic-red-ink: #a81d47;
        --aic-red-rim: #e57f9b;
        --aic-black-face: radial-gradient(130% 150% at 30% 0%, #ffffff 0%, #fbfaff 55%, #eef1ff 100%);
        --aic-black-ink: #25346f;
        --aic-black-mark: #a81d47;
        --aic-black-rim: #7f9ce0;
    }
    html[data-pieces-theme="golden"] #ai-coach-widget {
        --aic-red-face: radial-gradient(130% 150% at 30% 0%, #c81c33 0%, #a50b22 55%, #6a0517 100%);
        --aic-red-ink: #ffe08a;
        --aic-red-rim: #f4cc55;
        --aic-black-face: radial-gradient(130% 150% at 30% 0%, #2d313d 0%, #171a22 55%, #08090d 100%);
        --aic-black-ink: #fbeec4;
        --aic-black-mark: #ffd66b;
        --aic-black-rim: #d69b22;
    }
    html[data-pieces-theme="wooden"] #ai-coach-widget {
        --aic-red-face: radial-gradient(130% 150% at 30% 0%, #fbe3b4 0%, #ecc786 55%, #d7a662 100%);
        --aic-red-ink: #8a140c;
        --aic-red-rim: #80491d;
        --aic-black-face: radial-gradient(130% 150% at 30% 0%, #fbe3b4 0%, #ecc786 55%, #d7a662 100%);
        --aic-black-ink: #26120a;
        --aic-black-mark: #8a140c;
        --aic-black-rim: #80491d;
    }
    html[data-pieces-theme="ocean"] #ai-coach-widget {
        --aic-red-face: radial-gradient(130% 150% at 30% 0%, #ffffff 0%, #e8fbff 55%, #cdeef9 100%);
        --aic-red-ink: #9c1429;
        --aic-red-rim: #f0564b;
        --aic-black-face: radial-gradient(130% 150% at 30% 0%, #10669c 0%, #0a4673 55%, #04203d 100%);
        --aic-black-ink: #e8fdff;
        --aic-black-mark: #7ff3ff;
        --aic-black-rim: #3fd0f5;
    }
    html[data-pieces-theme="flame"] #ai-coach-widget {
        --aic-red-face: radial-gradient(130% 150% at 30% 0%, #fffbe8 0%, #ffeab0 55%, #ffd274 100%);
        --aic-red-ink: #8f1006;
        --aic-red-rim: #ff7a1a;
        --aic-black-face: radial-gradient(130% 150% at 30% 0%, #3c1912 0%, #220806 55%, #0f0303 100%);
        --aic-black-ink: #fff0c0;
        --aic-black-mark: #ffc03a;
        --aic-black-rim: #d9300c;
    }

    #ai-coach-widget *,
    #ai-coach-widget *::before,
    #ai-coach-widget *::after {
        box-sizing: border-box;
    }
    #ai-coach-widget .fas {
        margin-right: 0 !important;
    }
    #ai-coach-widget :focus-visible {
        outline: 2px solid var(--xq-rim);
        outline-offset: 2px;
    }

    /* --------------------------------------------------------------------------
       LAUNCHER — the set's red General inside the board's hover aura
       -------------------------------------------------------------------------- */
    #ai-chat-btn {
        appearance: none;
        -webkit-appearance: none;
        padding: 0;
        margin: 0;
        position: relative;
        display: block;
        width: 64px;
        height: 64px;
        border: 0;
        border-radius: 50%;
        background: transparent;
        cursor: pointer;
        box-shadow: 0 10px 26px var(--aic-drop), 0 0 22px var(--aic-glow);
        transition: transform 0.4s var(--aic-ease), box-shadow 0.4s ease;
    }
    /* Board aura ring (lantern dashes / petals / ruby studs / jade markers / waves / flames) */
    #ai-chat-btn::before {
        content: "";
        position: absolute;
        inset: -11px;
        background: var(--xq-fx-aura) center / contain no-repeat;
        opacity: 0.85;
        pointer-events: none;
        animation: aicSpin 18s linear infinite;
        transition: opacity 0.3s ease, inset 0.4s var(--aic-ease);
    }
    #ai-chat-btn:hover {
        transform: translateY(-3px) scale(1.08);
        box-shadow: 0 16px 32px var(--aic-drop-strong), 0 0 32px var(--aic-glow-strong);
    }
    #ai-chat-btn:hover::before {
        opacity: 1;
        inset: -13px;
        animation-duration: 6s;
    }
    #ai-chat-btn:active {
        transform: scale(0.95);
    }
    #ai-chat-btn[aria-expanded="true"]::before {
        opacity: 0.45;
    }
    @keyframes aicSpin {
        to { transform: rotate(360deg); }
    }

    #ai-chat-btn .aic-orb-piece {
        position: absolute;
        inset: 0;
        background: var(--aic-r-k) center / contain no-repeat;
        filter: var(--aic-piece-filter);
        pointer-events: none;
    }

    /* Attention pulse until the first open */
    #ai-chat-btn.is-attn::after {
        content: "";
        position: absolute;
        inset: -2px;
        border-radius: 50%;
        pointer-events: none;
        animation: aicPulse 2.4s ease-out infinite;
    }
    @keyframes aicPulse {
        0%   { box-shadow: 0 0 0 0 rgba(var(--xq-fx-glow-rgb), 0.6); }
        70%  { box-shadow: 0 0 0 18px rgba(var(--xq-fx-glow-rgb), 0); }
        100% { box-shadow: 0 0 0 0 rgba(var(--xq-fx-glow-rgb), 0); }
    }

    .ai-btn-badge {
        position: absolute;
        top: -7px;
        right: -9px;
        z-index: 2;
        background: var(--aic-gloss-hard), var(--aic-metal);
        color: var(--aic-metal-ink);
        font-size: 10px;
        font-weight: 800;
        line-height: 1;
        padding: 3px 7px;
        border-radius: 999px;
        border: 1px solid rgba(var(--xq-cream-rgb), 0.7);
        box-shadow: 0 3px 8px var(--aic-drop), 0 0 10px var(--aic-glow), inset 0 1px 2px rgba(var(--xq-cream-rgb), 0.85);
        letter-spacing: 0.5px;
    }

    /* --------------------------------------------------------------------------
       PANEL — board-tinted glass
       -------------------------------------------------------------------------- */
    #ai-chat-box {
        position: absolute;
        bottom: 78px;
        left: 0;
        width: 372px;
        height: 540px;
        max-height: calc(100vh - 125px);
        display: none; /* JS sets flex */
        flex-direction: column;
        overflow: hidden;
        isolation: isolate;
        border-radius: 22px;
        background:
            linear-gradient(155deg, rgba(var(--xq-cream-rgb), 0.12) 0%, rgba(var(--xq-cream-rgb), 0.03) 30%, transparent 55%),
            radial-gradient(120% 70% at 0% 0%, rgba(var(--xq-primary-rgb), 0.3), transparent 60%),
            radial-gradient(100% 60% at 100% 100%, rgba(var(--xq-accent-rgb), 0.1), transparent 60%),
            var(--aic-glass);
        backdrop-filter: var(--aic-blur);
        -webkit-backdrop-filter: var(--aic-blur);
        /* frame like the board's: shell colour between two accent rules */
        border: 4px solid var(--xq-board-shell);
        box-shadow:
            0 0 0 1px rgba(var(--xq-accent-rgb), 0.7),
            inset 0 0 0 1px rgba(var(--xq-accent-rgb), 0.55),
            0 18px 50px var(--aic-drop-strong),
            0 0 30px var(--aic-glow);
        transform-origin: bottom left;
        animation: aicOpen 0.4s var(--aic-ease);
    }
    #ai-chat-box > * {
        position: relative;
        z-index: 1;
    }
    @keyframes aicOpen {
        from { opacity: 0; transform: translateY(18px) scale(0.92); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    /* Header: lacquer + the board's own background pattern */
    #ai-coach-widget .chat-header {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 12px 14px;
        background:
            var(--aic-gloss),
            var(--xq-body-pattern, none) 0 0 / var(--xq-body-pattern-size, auto) repeat,
            linear-gradient(135deg, rgba(var(--xq-primary-rgb), 0.55), rgba(var(--xq-crimson-rgb), 0.2) 70%),
            var(--xq-board-shell);
        border-bottom: 1px solid rgba(var(--xq-accent-rgb), 0.4);
        box-shadow: inset 0 1px 0 rgba(var(--xq-cream-rgb), 0.4), inset 0 -6px 14px rgba(var(--xq-accent-rgb), 0.1);
        flex-shrink: 0;
    }
    #ai-coach-widget .chat-header > * {
        position: relative;
    }

    .aic-title {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .aic-avatar {
        position: relative;
        flex-shrink: 0;
        width: 38px;
        height: 38px;
        margin-left: 3px;
        border-radius: 50%;
        box-shadow: 0 0 14px var(--aic-glow);
    }
    .aic-avatar::before {
        content: "";
        position: absolute;
        inset: 0;
        background: var(--aic-r-n) center / contain no-repeat;
        filter: var(--aic-piece-filter);
    }
    .aic-avatar::after {
        content: "";
        position: absolute;
        inset: -7px;
        background: var(--xq-fx-aura) center / contain no-repeat;
        opacity: 0.8;
        pointer-events: none;
        animation: aicSpin 24s linear infinite;
    }
    .aic-title-text {
        font-family: "Fraunces", "Texturina", "Noto Sans JP", "Noto Sans KR", "Noto Sans SC", serif;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: 0.1px;
        text-transform: none;
        color: var(--aic-gold);
        text-shadow: 1px 1px 3px rgba(var(--xq-shadow-rgb), 0.75), 0 0 12px var(--aic-glow);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .aic-vip-tag {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.5px;
        padding: 3px 8px;
        border-radius: 999px;
        color: var(--aic-metal-ink);
        background: var(--aic-gloss-hard), var(--aic-metal);
        border: 1px solid rgba(var(--xq-cream-rgb), 0.6);
        box-shadow: 0 2px 6px var(--aic-drop), 0 0 10px var(--aic-glow), inset 0 1px 2px rgba(var(--xq-cream-rgb), 0.85);
    }

    #close-chat {
        appearance: none;
        -webkit-appearance: none;
        flex-shrink: 0;
        width: 30px;
        height: 30px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        border: 1px solid var(--aic-rim);
        background: var(--aic-gloss), rgba(var(--xq-shadow-rgb), 0.28);
        color: var(--aic-gold-soft);
        font-size: 14px;
        cursor: pointer;
        box-shadow: inset 0 1px 3px rgba(var(--xq-cream-rgb), 0.3);
        transition: all 0.3s var(--aic-ease);
    }
    #close-chat:hover {
        color: var(--aic-metal-ink);
        background: var(--aic-gloss-hard), var(--aic-metal);
        border-color: var(--xq-cream);
        transform: rotate(90deg);
    }

    /* Trial / upgrade banner */
    #ai-coach-widget .ai-trial-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 14px;
        font-size: 11.5px;
        font-weight: 500;
        color: var(--aic-gold-soft);
        background: linear-gradient(90deg, rgba(var(--xq-accent-rgb), 0.16), rgba(var(--xq-accent-rgb), 0.03));
        border-bottom: 1px solid var(--aic-line);
        flex-shrink: 0;
    }
    #ai-coach-widget .ai-trial-bar > span {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    #ai-coach-widget .ai-trial-bar .fa-gift {
        color: var(--aic-gold);
    }

    /* --------------------------------------------------------------------------
       BUTTONS (own classes, not the site .btn)
       -------------------------------------------------------------------------- */
    #ai-coach-widget .aic-btn {
        position: relative;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 999px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        line-height: 1.2;
        text-decoration: none !important;
        cursor: pointer;
        border: 1px solid transparent;
        backdrop-filter: blur(10px) saturate(160%);
        -webkit-backdrop-filter: blur(10px) saturate(160%);
        transition: transform 0.3s var(--aic-ease), box-shadow 0.3s ease, color 0.2s ease;
    }
    #ai-coach-widget .aic-btn::before {
        content: "";
        position: absolute;
        top: 0;
        left: -150%;
        width: 120%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(var(--xq-cream-rgb), 0.5), transparent);
        transform: skewX(-20deg);
        transition: left 0.6s ease;
        pointer-events: none;
    }
    #ai-coach-widget .aic-btn:hover::before { left: 150%; }
    #ai-coach-widget .aic-btn:hover { transform: translateY(-2px); }
    #ai-coach-widget .aic-btn-block {
        display: flex;
        width: 100%;
    }

    /* "ruby" = the Red piece face of the set */
    #ai-coach-widget .aic-btn-ruby {
        color: var(--aic-red-ink) !important;
        background: var(--aic-red-face);
        border: 2px solid var(--aic-red-rim);
        box-shadow: 0 6px 16px var(--aic-drop);
    }
    #ai-coach-widget .aic-btn-ruby:hover {
        box-shadow: 0 10px 22px var(--aic-drop-strong), 0 0 18px var(--aic-glow);
    }

    #ai-coach-widget .aic-btn-gold {
        color: var(--aic-metal-ink) !important;
        background: var(--aic-gloss-hard), var(--aic-metal);
        border-color: rgba(var(--xq-cream-rgb), 0.65);
        box-shadow: 0 6px 16px var(--aic-drop), 0 0 14px var(--aic-glow), inset 0 1px 3px rgba(var(--xq-cream-rgb), 0.85);
        font-weight: 800;
    }
    #ai-coach-widget .aic-btn-gold:hover {
        box-shadow: 0 10px 22px var(--aic-drop-strong), 0 0 22px var(--aic-glow-strong), inset 0 1px 3px rgba(var(--xq-cream-rgb), 0.95);
    }

    #ai-coach-widget .aic-btn-ghost {
        color: var(--aic-gold) !important;
        background: var(--aic-gloss), rgba(var(--xq-cream-rgb), 0.05);
        border-color: rgba(var(--xq-accent-rgb), 0.5);
        border-top-color: rgba(var(--xq-cream-rgb), 0.5);
        box-shadow: inset 0 1px 5px rgba(var(--xq-cream-rgb), 0.15);
    }
    #ai-coach-widget .aic-btn-ghost:hover {
        background: var(--aic-gloss), rgba(var(--xq-accent-rgb), 0.16);
        border-color: var(--aic-gold);
        box-shadow: 0 0 16px var(--aic-glow), inset 0 1px 8px rgba(var(--xq-cream-rgb), 0.25);
    }

    #ai-coach-widget .btn-upgrade-pill {
        position: relative;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        flex-shrink: 0;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 800;
        text-decoration: none !important;
        color: var(--aic-metal-ink) !important;
        background: var(--aic-gloss-hard), var(--aic-metal);
        border: 1px solid rgba(var(--xq-cream-rgb), 0.6);
        box-shadow: 0 2px 8px var(--aic-drop), inset 0 1px 2px rgba(var(--xq-cream-rgb), 0.85);
        transition: transform 0.3s var(--aic-ease), box-shadow 0.3s ease;
    }
    #ai-coach-widget .btn-upgrade-pill:hover {
        transform: scale(1.06);
        box-shadow: 0 3px 12px var(--aic-drop-strong), 0 0 14px var(--aic-glow-strong), inset 0 1px 2px rgba(var(--xq-cream-rgb), 0.95);
    }

    /* --------------------------------------------------------------------------
       MESSAGES
       -------------------------------------------------------------------------- */
    #ai-coach-widget .chat-body {
        flex: 1;
        min-height: 0;
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding: 16px 14px;
        overflow-y: auto;
        /* a faint xiangqi grid over the board's own page pattern */
        background:
            repeating-linear-gradient(90deg, rgba(var(--xq-accent-rgb), 0.09) 0 1px, transparent 1px 40px),
            repeating-linear-gradient(0deg, rgba(var(--xq-accent-rgb), 0.09) 0 1px, transparent 1px 40px),
            linear-gradient(rgba(var(--xq-surface-rgb), 0.35), rgba(var(--xq-surface-rgb), 0.35)),
            var(--xq-body-pattern, none) 0 0 / var(--xq-body-pattern-size, auto) repeat,
            linear-gradient(180deg, rgba(var(--xq-shadow-rgb), 0.08), rgba(var(--xq-shadow-rgb), 0.22));
        scrollbar-width: thin;
        scrollbar-color: rgba(var(--xq-accent-rgb), 0.65) transparent;
    }
    #ai-coach-widget .chat-body::-webkit-scrollbar { width: 8px; }
    #ai-coach-widget .chat-body::-webkit-scrollbar-track {
        background: transparent;
        box-shadow: none;
        border: 0;
    }
    #ai-coach-widget .chat-body::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, var(--xq-accent-hi), var(--xq-accent-lo));
        border: 2px solid rgb(var(--xq-surface-deep-rgb));
        border-radius: 6px;
    }

    #ai-coach-widget .msg {
        position: relative;
        max-width: 88%;
        padding: 10px 14px;
        font-size: 14px;
        line-height: 1.6;
        word-wrap: break-word;
        flex-shrink: 0;
        animation: aicMsgIn 0.3s ease-out;
    }
    @keyframes aicMsgIn {
        from { opacity: 0; transform: translateY(6px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* Coach = Black piece: its face, ink and rim, with the General beside it */
    #ai-coach-widget .msg-ai {
        align-self: flex-start;
        margin-left: 34px;
        max-width: calc(94% - 34px);
        color: var(--aic-black-ink);
        background: var(--aic-black-face);
        border: 2px solid var(--aic-black-rim);
        border-radius: 18px 18px 18px 6px;
        box-shadow: 0 6px 18px rgba(var(--xq-shadow-rgb), 0.4);
    }
    #ai-coach-widget .msg-ai::before {
        content: "";
        position: absolute;
        left: -36px;
        bottom: -2px;
        width: 28px;
        height: 28px;
        background: var(--aic-b-k) center / contain no-repeat;
        filter: var(--aic-piece-filter);
    }
    #ai-coach-widget .msg-ai strong,
    #ai-coach-widget .msg-ai b {
        color: var(--aic-black-mark);
    }
    #ai-coach-widget .msg-ai a:not(.aic-btn) {
        color: var(--aic-black-mark);
        font-weight: 700;
        text-decoration: underline;
        text-underline-offset: 2px;
    }
    #ai-coach-widget .msg-ai a:not(.aic-btn):hover {
        color: var(--aic-black-ink);
    }
    #ai-coach-widget .msg-ai ul,
    #ai-coach-widget .msg-ai ol {
        margin: 6px 0;
        padding-left: 18px;
    }
    #ai-coach-widget .msg-ai p { margin: 0 0 6px; }
    #ai-coach-widget .msg-ai p:last-child { margin-bottom: 0; }
    #ai-coach-widget .msg-ai code {
        padding: 1px 6px;
        border-radius: 6px;
        font-size: 12.5px;
        color: inherit;
        background: rgba(var(--xq-shadow-rgb), 0.12);
        border: 1px solid var(--aic-black-rim);
    }
    /* ghost buttons sit on the piece face here, so they take its ink */
    #ai-coach-widget .msg-ai:not(.msg-card) .aic-btn-ghost {
        color: var(--aic-black-ink) !important;
        background: transparent;
        border: 2px solid var(--aic-black-rim);
    }

    /* You = Red piece */
    #ai-coach-widget .msg-user {
        align-self: flex-end;
        font-weight: 600;
        color: var(--aic-red-ink);
        background: var(--aic-red-face);
        border: 2px solid var(--aic-red-rim);
        border-radius: 18px 18px 6px 18px;
        box-shadow: 0 6px 18px rgba(var(--xq-shadow-rgb), 0.4);
    }

    /* Welcome / VIP card: a board panel rather than a piece */
    #ai-coach-widget .msg-card {
        max-width: 100%;
        width: 100%;
        margin-left: 0;
        align-self: stretch;
        text-align: center;
        padding: 22px 16px 18px;
        color: var(--aic-text);
        background:
            linear-gradient(165deg, rgba(var(--xq-surface-hi-rgb), 0.95), rgba(var(--xq-surface-deep-rgb), 0.97));
        border: 1px solid rgba(var(--xq-accent-rgb), 0.55);
        border-radius: 16px;
    }
    #ai-coach-widget .msg-card::before {
        content: none;
    }
    #ai-coach-widget .msg-card strong {
        color: var(--aic-gold);
    }
    .aic-medal {
        position: relative;
        width: 56px;
        height: 56px;
        margin: 0 auto 14px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 23px;
        color: var(--aic-red-ink);
        background: var(--aic-red-face);
        border: 3px solid var(--aic-red-rim);
        box-shadow: 0 0 20px var(--aic-glow);
    }
    .aic-medal--piece {
        border: 0;
        background: var(--aic-r-k) center / contain no-repeat;
    }
    .aic-medal::after {
        content: "";
        position: absolute;
        inset: -10px;
        background: var(--xq-fx-aura) center / contain no-repeat;
        pointer-events: none;
        animation: aicSpin 20s linear infinite;
    }
    .aic-card-title {
        display: block;
        font-family: "Fraunces", "Texturina", serif;
        font-size: 16px;
        font-weight: 600;
        letter-spacing: 0.1px;
        text-transform: none;
        color: var(--aic-gold);
        text-shadow: 1px 1px 3px rgba(var(--xq-shadow-rgb), 0.7), 0 0 10px var(--aic-glow);
    }
    .aic-card-text {
        margin: 6px 0 14px;
        font-size: 12.5px;
        line-height: 1.55;
        color: var(--aic-text-soft);
    }
    .aic-card-actions {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .aic-inline-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
    }

    .aic-upsell {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid var(--aic-black-rim);
        font-size: 12px;
    }
    .aic-upsell .fa-bolt {
        color: var(--aic-black-mark);
    }

    /* Thinking: a Soldier, a Horse and a Cannon of the set hop in turn */
    .aic-typing {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12.5px;
    }
    .aic-dots {
        display: inline-flex;
        gap: 3px;
    }
    .aic-dots i {
        width: 18px;
        height: 18px;
        background: var(--aic-r-p) center / contain no-repeat;
        filter: var(--aic-piece-filter);
        animation: aicDot 1.1s ease-in-out infinite;
    }
    .aic-dots i:nth-child(2) { background-image: var(--aic-r-n); animation-delay: 0.15s; }
    .aic-dots i:nth-child(3) { background-image: var(--aic-r-c); animation-delay: 0.3s; }
    @keyframes aicDot {
        0%, 60%, 100% { transform: translateY(0) scale(0.92); }
        30%           { transform: translateY(-6px) scale(1.08); }
    }

    /* --------------------------------------------------------------------------
       QUICK ACTIONS
       -------------------------------------------------------------------------- */
    #ai-coach-widget .quick-actions-area {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 9px 12px;
        background: linear-gradient(180deg, rgba(var(--xq-cream-rgb), 0.06), rgba(var(--xq-shadow-rgb), 0.15));
        border-top: 1px solid var(--aic-line);
        flex-shrink: 0;
    }
    #ai-coach-widget .quick-btn {
        appearance: none;
        -webkit-appearance: none;
        position: relative;
        overflow: hidden;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.2;
        color: var(--aic-gold-soft);
        text-shadow: 0 1px 2px rgba(var(--xq-shadow-rgb), 0.5);
        background: var(--aic-gloss), rgba(var(--xq-cream-rgb), 0.05);
        border: 1px solid rgba(var(--xq-accent-rgb), 0.38);
        border-top-color: rgba(var(--xq-cream-rgb), 0.42);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        box-shadow: inset 0 1px 5px rgba(var(--xq-cream-rgb), 0.1);
        cursor: pointer;
        transition: all 0.3s var(--aic-ease);
    }
    #ai-coach-widget .quick-btn .fas {
        color: var(--aic-gold);
        font-size: 11px;
    }
    #ai-coach-widget .quick-btn:hover {
        color: var(--aic-gold);
        background: var(--aic-gloss), rgba(var(--xq-accent-rgb), 0.16);
        border-color: var(--aic-gold);
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(var(--xq-shadow-rgb), 0.4), 0 0 14px var(--aic-glow), inset 0 1px 8px rgba(var(--xq-cream-rgb), 0.2);
    }

    /* --------------------------------------------------------------------------
       FOOTER: input + send
       -------------------------------------------------------------------------- */
    #ai-coach-widget .chat-footer {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px 12px;
        background: linear-gradient(180deg, rgba(var(--xq-cream-rgb), 0.05), rgba(var(--xq-shadow-rgb), 0.22));
        border-top: 1px solid rgba(var(--xq-accent-rgb), 0.3);
        flex-shrink: 0;
    }

    /* Input: board paper with board ink */
    #ai-coach-widget #chat-input {
        flex: 1;
        min-width: 0;
        height: 40px;
        padding: 0 16px;
        border-radius: 999px;
        font-family: inherit;
        font-size: 13.5px;
        color: var(--xq-ink);
        background:
            linear-gradient(180deg, rgba(var(--xq-cream-rgb), 0.55) 0%, transparent 55%),
            rgba(var(--xq-paper-rgb), 0.9) !important;
        border: 1px solid rgba(var(--xq-cream-rgb), 0.6) !important;
        box-shadow: inset 0 2px 5px rgba(var(--xq-ink-rgb), 0.22), 0 2px 8px rgba(var(--xq-shadow-rgb), 0.25);
        transition: box-shadow 0.25s ease, border-color 0.25s ease;
    }
    #ai-coach-widget #chat-input::placeholder {
        color: rgba(var(--xq-ink-rgb), 0.55);
    }
    #ai-coach-widget #chat-input:focus {
        outline: none;
        border-color: var(--aic-gold) !important;
        box-shadow: 0 0 0 0.22rem rgba(var(--xq-fx-glow-rgb), 0.35), 0 0 18px var(--aic-glow) !important;
    }

    #ai-coach-widget #send-chat {
        appearance: none;
        -webkit-appearance: none;
        position: relative;
        overflow: hidden;
        flex-shrink: 0;
        width: 40px;
        height: 40px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        border: 2px solid var(--aic-red-rim);
        font-size: 14px;
        color: var(--aic-red-ink);
        background: var(--aic-red-face);
        box-shadow: 0 6px 14px var(--aic-drop), 0 0 14px var(--aic-glow);
        cursor: pointer;
        transition: transform 0.3s var(--aic-ease), box-shadow 0.3s ease;
    }
    #ai-coach-widget #send-chat:hover {
        transform: scale(1.1) rotate(-8deg);
        box-shadow: 0 10px 20px var(--aic-drop-strong), 0 0 22px var(--aic-glow-strong);
    }
    #ai-coach-widget #send-chat:active {
        transform: scale(0.95);
    }

    #ai-coach-widget .chat-footer-guest {
        justify-content: center;
        font-size: 12px;
        color: var(--aic-text-soft);
        text-shadow: 0 1px 2px rgba(var(--xq-shadow-rgb), 0.5);
    }
    #ai-coach-widget .chat-footer-guest .fa-lock { color: var(--aic-gold); }
    #ai-coach-widget .chat-footer-guest a {
        color: var(--aic-gold);
        font-weight: 700;
        text-decoration: underline;
        text-underline-offset: 2px;
    }
    #ai-coach-widget .chat-footer-guest a:hover { color: var(--xq-cream); }

    /* --------------------------------------------------------------------------
       FALLBACKS, RESPONSIVE, REDUCED MOTION / TRANSPARENCY
       -------------------------------------------------------------------------- */
    @supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) {
        #ai-chat-box { background-color: var(--aic-glass-solid); }
    }

    @media (max-width: 576px) {
        #ai-coach-widget {
            bottom: 16px;
            left: 14px;
        }
        #ai-chat-box {
            width: calc(100vw - 28px);
            height: min(540px, calc(100vh - 110px));
        }
    }

    @media (prefers-reduced-motion: reduce) {
        #ai-chat-btn::before,
        #ai-chat-btn.is-attn::after,
        #ai-chat-box,
        #ai-coach-widget .msg,
        .aic-avatar::after,
        .aic-medal::after,
        .aic-dots i {
            animation: none;
        }
        #ai-chat-btn,
        #ai-chat-btn::before,
        #close-chat,
        #ai-coach-widget .aic-btn,
        #ai-coach-widget .quick-btn,
        #ai-coach-widget #send-chat {
            transition: none;
        }
    }

    @media (prefers-reduced-transparency: reduce) {
        #ai-chat-box, #ai-coach-widget .aic-btn,
        #ai-coach-widget .quick-btn, #ai-coach-widget #chat-input {
            -webkit-backdrop-filter: none;
            backdrop-filter: none;
        }
        #ai-chat-box { background-color: var(--aic-glass-solid); }
    }
</style>

<div id="ai-coach-widget">
    <div id="ai-chat-box" role="dialog" aria-label="{{ __('Trợ lý Cờ Tướng AI') }}">
        <div class="chat-header">
            <div class="aic-title">
                <span class="aic-avatar" aria-hidden="true"></span>
                <span class="aic-title-text">{{ __('Trợ lý Cờ Tướng AI') }}</span>
                @auth
                    @if(auth()->user()->isVip())
                        <span class="aic-vip-tag"><i class="fas fa-crown"></i> VIP</span>
                    @endif
                @endauth
            </div>
            <button type="button" id="close-chat" aria-label="{{ __('Đóng') }}"><i class="fas fa-times"></i></button>
        </div>

        @auth
            @if(!auth()->user()->isVip())
                <div class="ai-trial-bar">
                    <span><i class="fas fa-gift"></i> {{ __('Dùng thử miễn phí: 2 lượt/ngày') }}</span>
                    <a href="{{ localized_url('app.vip') ?? '/vip' }}" class="btn-upgrade-pill">
                        <i class="fas fa-crown"></i> {{ __('Nâng cấp VIP') }}
                    </a>
                </div>
            @endif
        @endauth

        <div class="chat-body" id="chat-messages" role="log" aria-live="polite">
            @guest
                <div class="msg msg-ai msg-card">
                    <div class="aic-medal aic-medal--piece" aria-hidden="true"></div>
                    <strong class="aic-card-title">{{ __('Xin chào bạn!') }}</strong>
                    <p class="aic-card-text">
                        {{ __('Vui lòng đăng nhập để sử dụng Trợ lý AI Coach phân tích thế trận và gợi ý nước đi.') }}
                    </p>
                    <div class="aic-card-actions">
                        <a href="{{ localized_url('login') }}?redirect={{ urlencode(url()->current()) }}" class="aic-btn aic-btn-ruby aic-btn-block">
                            <i class="fas fa-sign-in-alt"></i> {{ __('Đăng nhập ngay') }}
                        </a>
                        <a href="{{ localized_url('app.vip') ?? '/vip' }}" class="aic-btn aic-btn-ghost aic-btn-block">
                            <i class="fas fa-crown"></i> {{ __('Xem quyền lợi VIP') }}
                        </a>
                    </div>
                </div>
            @else
                <div class="msg msg-ai">
                    @if(auth()->user()->isVip())
                        {{ __('Xin chào Kỳ thủ VIP! Tôi là Trợ lý AI. Bạn cần gợi ý nước đi hay đánh giá thế trận?') }}
                    @else
                        {{ __('Xin chào! Bạn có 2 lượt hỏi AI miễn phí mỗi ngày. Nâng cấp VIP để sử dụng không giới hạn.') }}
                    @endif
                </div>
            @endguest
        </div>

        @auth
            <div class="quick-actions-area">
                <button type="button" class="quick-btn" onclick="askAI('{{ __('Gợi ý nước đi') }}')">
                    <i class="fas fa-lightbulb"></i> {{ __('Gợi ý nước đi') }}
                </button>
                <button type="button" class="quick-btn" onclick="askAI('{{ __('Đánh giá thế cờ') }}')">
                    <i class="fas fa-balance-scale"></i> {{ __('Đánh giá thế cờ') }}
                </button>
                <button type="button" class="quick-btn" onclick="askAI('{{ __('Bên nào đang ưu thế?') }}')">
                    <i class="fas fa-flag"></i> {{ __('Bên nào đang ưu thế?') }}
                </button>
            </div>

            <div class="chat-footer">
                <input type="text" id="chat-input" placeholder="{{ __('Nhập câu hỏi...') }}" autocomplete="off" aria-label="{{ __('Nhập câu hỏi...') }}">
                <button type="button" id="send-chat" aria-label="{{ __('Gửi') }}"><i class="fas fa-paper-plane"></i></button>
            </div>
        @else
            <div class="chat-footer chat-footer-guest">
                <span><i class="fas fa-lock"></i> <a href="{{ localized_url('login') }}?redirect={{ urlencode(url()->current()) }}">{{ __('Đăng nhập') }}</a> {{ __('để mở khóa chat') }}</span>
            </div>
        @endauth
    </div>

    <button type="button" id="ai-chat-btn" class="is-attn" title="{{ __('Trợ lý AI Coach') }}" aria-label="{{ __('Trợ lý AI Coach') }}" aria-expanded="false">
        <span class="aic-orb-piece" aria-hidden="true"></span>
        <span class="ai-btn-badge">AI</span>
    </button>
</div>

<script>
    (function() {
        const isUserAuth = {{ auth()->check() ? 'true' : 'false' }};
        const isUserVip = {{ (auth()->check() && auth()->user()->isVip()) ? 'true' : 'false' }};
        const vipUpgradeUrl = '{{ localized_url("app.vip") ?? "/vip" }}';
        const loginRedirectUrl = '{{ localized_url("login") }}?redirect=' + encodeURIComponent(window.location.href);

        const chatBox = document.getElementById('ai-chat-box');
        const chatBtn = document.getElementById('ai-chat-btn');
        const closeChat = document.getElementById('close-chat');
        const messagesContainer = document.getElementById('chat-messages');

        if (!chatBtn || !chatBox) return;

        function setOpen(open) {
            chatBox.style.display = open ? 'flex' : 'none';
            chatBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                chatBtn.classList.remove('is-attn'); // dừng vòng xung sau lần mở đầu tiên
                const inputEl = document.getElementById('chat-input');
                if (inputEl) inputEl.focus();
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            }
        }

        chatBtn.addEventListener('click', () => setOpen(chatBox.style.display !== 'flex'));

        if (closeChat) {
            closeChat.addEventListener('click', () => setOpen(false));
        }

        const widgetRoot = document.getElementById('ai-coach-widget');
        const isOpen = () => chatBox.style.display === 'flex';

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isOpen()) setOpen(false);
        });

        // Bấm ra ngoài widget thì đóng chat.
        // Dùng pointerdown (chạy trước click) + composedPath() để vẫn nhận đúng khi
        // phần tử bên trong bị gỡ khỏi DOM ngay sau đó (vd: tin nhắn "đang suy nghĩ").
        document.addEventListener('pointerdown', (e) => {
            if (!isOpen()) return;
            const path = e.composedPath ? e.composedPath() : [];
            const inside = path.length ? path.includes(widgetRoot) : widgetRoot.contains(e.target);
            if (!inside) setOpen(false);
        });

        const sendBtn = document.getElementById('send-chat');
        const inputField = document.getElementById('chat-input');

        if (sendBtn && inputField) {
            sendBtn.addEventListener('click', () => {
                const msg = inputField.value.trim();
                if (msg) {
                    askAI(msg);
                    inputField.value = '';
                }
            });

            inputField.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') sendBtn.click();
            });
        }

        window.askAI = async function(message) {
            if (!isUserAuth) {
                appendMessage(
                    '⚠️ {{ __("Vui lòng đăng nhập để tiếp tục trò chuyện.") }}' +
                    '<div class="aic-inline-actions">' +
                        '<a href="' + loginRedirectUrl + '" class="aic-btn aic-btn-ruby"><i class="fas fa-sign-in-alt"></i> {{ __("Đăng nhập ngay") }}</a>' +
                        '<a href="' + vipUpgradeUrl + '" class="aic-btn aic-btn-ghost"><i class="fas fa-crown"></i> {{ __("Gói VIP") }}</a>' +
                    '</div>',
                    'ai'
                );
                return;
            }

            appendMessage(escapeHtml(message), 'user');

            if (typeof game === 'undefined') {
                appendMessage("⚠️ {{ __('Không tìm thấy bàn cờ.') }}", 'ai');
                return;
            }

            const currentFen = game.fen();
            const loadingId = appendMessage(
                '<span class="aic-typing"><span class="aic-dots"><i></i><i></i><i></i></span> {{ __("Đang suy nghĩ...") }}</span>',
                'ai'
            );

            try {
                const response = await fetch('/api/chess/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        fen: currentFen,
                        message: message
                    })
                });
                const data = await response.json();
                removeMessage(loadingId);

                if (data.success) {
                    let replyHtml = data.reply;
                    if (!isUserVip) {
                        replyHtml += '<div class="aic-upsell"><i class="fas fa-bolt"></i><span><a href="' + vipUpgradeUrl + '">{{ __("Nâng cấp VIP (Chỉ 19k)") }}</a> {{ __("để hỏi AI không giới hạn!") }}</span></div>';
                    }
                    appendMessage(replyHtml, 'ai');
                } else if (data.require_vip) {
                    appendMessage(
                        '<div class="aic-medal"><i class="fas fa-crown"></i></div>' +
                        '<strong class="aic-card-title" style="font-size:14px;">' + data.reply + '</strong>' +
                        '<div class="aic-card-actions" style="margin-top:12px;">' +
                            '<a href="' + vipUpgradeUrl + '" class="aic-btn aic-btn-gold aic-btn-block"><i class="fas fa-bolt"></i> {{ __("Nâng cấp VIP (Chỉ 19k)") }}</a>' +
                        '</div>',
                        'ai',
                        'msg-card'
                    );
                } else if (data.require_login) {
                    appendMessage(
                        data.reply +
                        '<div class="aic-inline-actions"><a href="' + loginRedirectUrl + '" class="aic-btn aic-btn-ruby"><i class="fas fa-sign-in-alt"></i> {{ __("Đăng nhập") }}</a></div>',
                        'ai'
                    );
                } else {
                    appendMessage(data.reply || "{{ __('Xin lỗi, tôi gặp chút trục trặc khi kết nối.') }}", 'ai');
                }
            } catch (error) {
                removeMessage(loadingId);
                appendMessage("{{ __('Lỗi kết nối server.') }}", 'ai');
                console.error(error);
            }
        };

        function escapeHtml(str) {
            const d = document.createElement('div');
            d.textContent = str;
            return d.innerHTML;
        }

        function appendMessage(html, sender, extraClass) {
            const div = document.createElement('div');
            div.className = `msg msg-${sender}` + (extraClass ? ' ' + extraClass : '');
            div.innerHTML = html;
            div.id = 'msg-' + Date.now() + '-' + Math.random().toString(36).substr(2, 4);
            messagesContainer.appendChild(div);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
            return div.id;
        }

        function removeMessage(id) {
            const el = document.getElementById(id);
            if (el) el.remove();
        }
    })();
</script>
