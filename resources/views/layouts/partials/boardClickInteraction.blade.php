<style>
    /* ==========================================================================
       BOARD INTERACTION — themed hover, selection, moves, captures, last move
       Colours and ornaments come from the --xq-fx-* / --xq-arrow-* tokens in
       public/css/themes.css, one set per board theme.
       Classes set by paint(): click-board (on #ban-co), click-movable,
       click-selected, click-target, click-last-from, click-last-to
       Layers inside a square: ::before (under the piece) < img < ::after
       ========================================================================== */
    #ban-co .square-2b8ce { pointer-events: auto !important; cursor: pointer; }
    #ban-co .square-2b8ce.click-target { cursor: pointer !important; }

    /* Pieces sit above the halo layers */
    #ban-co .square-2b8ce img {
        position: relative;
        z-index: 2;
        transition: transform .26s cubic-bezier(.34, 1.7, .5, 1), filter .22s ease;
    }
    /* Pieces that cannot be played right now keep the normal arrow */
    #ban-co.click-board .square-2b8ce:not(.click-movable):not(.click-target):not(.click-selected) img {
        cursor: default !important;
    }

    /* ---------- Last move: themed ring (to) + glowing bead (from) ---------- */
    #ban-co .click-last-to img {
        border-radius: 50%;
        outline: 2.5px solid var(--xq-fx-main);
        outline-offset: 1px;
        box-shadow: 0 0 0 5px rgba(var(--xq-fx-glow-rgb), .28), 0 0 14px rgba(var(--xq-fx-glow-rgb), .85);
    }
    #ban-co .click-last-from::after {
        content: '';
        position: absolute; inset: 39%;
        border-radius: 50%;
        background: radial-gradient(circle at 35% 30%, #fff, var(--xq-fx-main) 70%);
        box-shadow: 0 0 0 1.5px var(--xq-fx-deep), 0 0 10px rgba(var(--xq-fx-glow-rgb), .9);
        pointer-events: none; z-index: 3;
    }

    /* ---------- Last move arrow (one arrow, coloured for the side that moved) ---------- */
    #ban-co .click-arrow-layer {
        position: absolute;
        left: 0; top: 0;
        width: 100%; height: 100%;
        overflow: visible;
        pointer-events: none;
        z-index: 6;
        filter:
            drop-shadow(0 3px 3px rgba(20, 8, 4, .55))
            drop-shadow(0 0 7px rgba(var(--xq-fx-glow-rgb), .75));
    }
    #ban-co .click-arrow__inner {
        transform-origin: 0 0;
        animation:
            clickArrowIn .32s cubic-bezier(.175, .885, .32, 1.275) both,
            clickArrowPulse 2.2s ease-in-out .35s infinite;
    }
    #ban-co .click-arrow__body {
        fill: url(#clickArrowRed);
        stroke: var(--xq-arrow-red-edge);
        stroke-linejoin: round;
        opacity: .93;
    }
    #ban-co .click-arrow--black .click-arrow__body {
        fill: url(#clickArrowBlack);
        stroke: var(--xq-arrow-black-edge);
    }
    #ban-co .click-arrow__gloss { fill: rgba(255, 255, 255, .6); }
    #ban-co .click-arrow__rim   { fill: none; stroke: rgba(255, 255, 255, .55); stroke-linejoin: round; }

    @keyframes clickArrowIn {
        from { transform: scaleX(.05); opacity: 0; }
        to   { transform: scaleX(1);   opacity: 1; }
    }
    @keyframes clickArrowPulse {
        0%, 100% { opacity: 1; }
        50%      { opacity: .82; }
    }

    /* ==================== Hover (mouse / trackpad only) ====================
       Playable piece : jumps up, themed aura spins in, light sweeps across it
       Other pieces   : a quiet nudge, so "yours to move" is obvious
       Legal square   : a ghost of the selected piece previews the move
       Capture        : the ring tightens on the victim
       Boards without click-board (setup, puzzle editor) treat every piece as playable. */
    @media (hover: hover) {
        #ban-co.click-board .square-2b8ce:not(.click-movable):not(.click-target):not(.click-selected):hover img {
            transform: scale(1.04) !important;
            filter: drop-shadow(0 3px 3px rgba(0, 0, 0, .4)) !important;
        }

        #ban-co .square-2b8ce.click-movable:not(.click-selected):hover,
        #ban-co:not(.click-board):not(.pz-armed) .square-2b8ce:not(.pz-selected):has(img):hover {
            z-index: 5;
            background: radial-gradient(circle,
                rgba(var(--xq-fx-glow-rgb), .75) 0%, rgba(var(--xq-fx-glow-rgb), .3) 52%, transparent 74%) !important;
        }
        #ban-co .square-2b8ce.click-movable:not(.click-selected):hover img,
        #ban-co:not(.click-board):not(.pz-armed) .square-2b8ce:not(.pz-selected):hover img {
            transform: translateY(-7px) scale(1.16) !important;
            filter:
                drop-shadow(0 10px 6px rgba(0, 0, 0, .5))
                drop-shadow(0 0 3px var(--xq-fx-hi))
                drop-shadow(0 0 11px rgba(var(--xq-fx-glow-rgb), 1))
                brightness(1.08) !important;
        }
        /* Aura: stays on the board while the piece floats above it */
        #ban-co .square-2b8ce.click-movable:not(.click-selected):hover::before,
        #ban-co:not(.click-board):not(.pz-armed) .square-2b8ce:not(.pz-selected):has(img):hover::before {
            content: '';
            position: absolute; inset: -30%;
            background: var(--xq-fx-aura) center / contain no-repeat;
            filter: drop-shadow(0 0 5px rgba(var(--xq-fx-glow-rgb), .9));
            pointer-events: none; z-index: 1;
            animation: clickAuraIn .34s cubic-bezier(.34, 1.56, .64, 1) both,
                       clickSpin 7s linear .34s infinite;
        }
        /* Light sweeping across the lifted piece */
        #ban-co .square-2b8ce.click-movable:not(.click-selected):hover::after,
        #ban-co:not(.click-board):not(.pz-armed) .square-2b8ce:not(.pz-selected):has(img):hover::after {
            content: '';
            position: absolute; inset: 0;
            border-radius: 50%;
            transform: translateY(-7px) scale(1.1);
            background: linear-gradient(115deg,
                transparent 38%, rgba(255, 255, 255, .75) 50%, transparent 62%) no-repeat;
            background-size: 260% 100%;
            mix-blend-mode: soft-light;
            pointer-events: none; z-index: 3;
            animation: clickSheen 1.5s ease-in-out infinite;
        }

        /* Legal empty square: ghost preview inside a spinning aura */
        #ban-co .square-2b8ce.click-target:not(:has(img)):hover {
            z-index: 5;
            background: radial-gradient(circle,
                rgba(var(--xq-fx-glow-rgb), .65), rgba(var(--xq-fx-glow-rgb), .22) 55%, transparent 76%) !important;
        }
        #ban-co .square-2b8ce.click-target:not(:has(img)):hover::before {
            inset: 0;
            background: var(--xq-ghost, none) center / contain no-repeat;
            opacity: .62;
            filter: drop-shadow(0 6px 5px rgba(0, 0, 0, .4));
            animation: clickGhost 1.2s ease-in-out infinite;
            z-index: 2;
        }
        #ban-co .square-2b8ce.click-target:not(:has(img)):hover::after {
            inset: -30%;
            background-image: var(--xq-fx-aura);
            filter: drop-shadow(0 0 6px rgba(var(--xq-fx-glow-rgb), 1));
            animation: clickAuraIn .3s cubic-bezier(.34, 1.56, .64, 1) both,
                       clickSpin 5s linear .3s infinite;
        }

        /* Capture: lock on */
        #ban-co .square-2b8ce.click-target:has(img):hover { z-index: 5; }
        #ban-co .square-2b8ce.click-target:has(img):hover::after {
            inset: -8%;
            filter: drop-shadow(0 0 8px rgba(var(--xq-fx-capture-rgb), 1)) brightness(1.15);
            animation: clickSpin 1.4s linear infinite;
        }
        #ban-co .square-2b8ce.click-target:has(img):hover img {
            transform: scale(.94);
            animation: clickShiver .45s ease-in-out infinite;
        }
    }

    /* ---------- Selected piece: held up, themed halo + breathing aura ---------- */
    #ban-co .square-2b8ce.click-selected {
        background: radial-gradient(circle,
            rgba(var(--xq-fx-glow-rgb), .8) 0%, rgba(var(--xq-fx-glow-rgb), .32) 55%, transparent 76%) !important;
        z-index: 4;
    }
    #ban-co .square-2b8ce.click-selected img,
    #ban-co .square-2b8ce.click-selected:hover img {
        transform: translateY(-8px) scale(1.18) !important;
        filter:
            drop-shadow(0 12px 7px rgba(0, 0, 0, .5))
            drop-shadow(0 0 3px var(--xq-fx-hi))
            drop-shadow(0 0 12px rgba(var(--xq-fx-glow-rgb), 1)) !important;
    }
    #ban-co .square-2b8ce.click-selected::before {
        content: '';
        position: absolute; inset: -34%;
        background: var(--xq-fx-aura) center / contain no-repeat;
        filter: drop-shadow(0 0 7px rgba(var(--xq-fx-glow-rgb), 1));
        pointer-events: none; z-index: 1;
        animation: clickSelectedAura 6s linear infinite;
    }

    /* ---------- Legal move (empty square): the theme's marker + a ripple ---------- */
    #ban-co .click-target::after {
        content: '';
        position: absolute; inset: 26%;
        background: var(--xq-fx-mark) center / contain no-repeat;
        filter:
            drop-shadow(0 3px 3px rgba(20, 8, 4, .45))
            drop-shadow(0 0 6px rgba(var(--xq-fx-glow-rgb), .95));
        pointer-events: none; z-index: 3;
        animation: clickMarkIn .38s cubic-bezier(.34, 1.56, .64, 1) both,
                   clickMarkBreath 2.2s ease-in-out .4s infinite;
    }
    #ban-co .click-target::before {
        content: '';
        position: absolute; inset: 31%;
        border-radius: 50%;
        border: 2px solid var(--xq-fx-main);
        opacity: 0;
        pointer-events: none; z-index: 2;
        animation: clickRipple 2.2s ease-out .4s infinite;
    }
    /* Tiny cascade so the markers "bloom" across the board instead of all at once */
    #ban-co .click-target:nth-child(2n)::after { animation-delay: .04s, .44s; }
    #ban-co .click-target:nth-child(3n)::after { animation-delay: .08s, .48s; }
    #ban-co .click-target:nth-child(5n)::after { animation-delay: .12s, .52s; }

    /* ---------- Capture (square holds an enemy piece): turning lock-on ring ---------- */
    #ban-co .click-target:has(img)::before {
        inset: -4%;
        border: 0;
        opacity: 1;
        background: radial-gradient(circle,
            rgba(var(--xq-fx-capture-rgb), .75), rgba(var(--xq-fx-capture-rgb), .35) 58%, transparent 74%);
        animation: clickEmberBreath 1.2s ease-in-out infinite;
        z-index: 1;
    }
    #ban-co .click-target:has(img)::after {
        inset: -17%;
        background-image: var(--xq-fx-lock);
        filter: drop-shadow(0 0 6px rgba(var(--xq-fx-capture-rgb), .95));
        animation: clickRingIn .34s cubic-bezier(.34, 1.56, .64, 1) both,
                   clickSpin 6s linear .34s infinite;
    }
    #ban-co .click-target:has(img) img {
        filter: drop-shadow(0 0 9px rgba(var(--xq-fx-capture-rgb), 1));
    }

    @keyframes clickSpin { to { transform: rotate(360deg); } }
    @keyframes clickAuraIn {
        from { transform: scale(.5) rotate(-120deg); opacity: 0; }
        to   { transform: scale(1) rotate(0deg); opacity: 1; }
    }
    @keyframes clickSheen {
        from { background-position: 120% 0; }
        to   { background-position: -20% 0; }
    }
    @keyframes clickGhost {
        0%, 100% { transform: translateY(-3px) scale(1); }
        50%      { transform: translateY(-7px) scale(1.06); }
    }
    @keyframes clickShiver {
        0%, 100% { translate: 0 0; }
        25%      { translate: -1.5px 0; }
        75%      { translate: 1.5px 0; }
    }
    @keyframes clickSelectedAura {
        0%        { transform: rotate(0deg)   scale(.94); }
        25%       { transform: rotate(90deg)  scale(1.05); }
        50%       { transform: rotate(180deg) scale(.94); }
        75%       { transform: rotate(270deg) scale(1.05); }
        100%      { transform: rotate(360deg) scale(.94); }
    }
    @keyframes clickMarkIn {
        from { transform: scale(0) rotate(-90deg); opacity: 0; }
        to   { transform: scale(1) rotate(0deg); opacity: 1; }
    }
    @keyframes clickMarkBreath {
        0%, 100% { transform: scale(1); }
        50%      { transform: scale(1.16); }
    }
    @keyframes clickRipple {
        0%   { transform: scale(1);   opacity: .85; }
        100% { transform: scale(2.5); opacity: 0; }
    }
    @keyframes clickEmberBreath {
        0%, 100% { opacity: .65; }
        50%      { opacity: 1; }
    }
    @keyframes clickRingIn {
        from { transform: scale(1.5) rotate(-90deg); opacity: 0; }
        to   { transform: scale(1) rotate(0deg); opacity: 1; }
    }

    /* Existing highlight helpers stay neutral */
    #ban-co .highlight-red, #ban-co .highlight-black { background: transparent !important; box-shadow: none !important; }

    #ban-co .square-2b8ce.last-move-from {
        background: none !important;
    }
    #ban-co .square-2b8ce.last-move-to {
        box-shadow: none !important;
        background: none !important;
    }

    @media (prefers-reduced-motion: reduce) {
        #ban-co .square-2b8ce::before,
        #ban-co .square-2b8ce::after,
        #ban-co .square-2b8ce img,
        #ban-co .click-arrow__inner { animation: none !important; }
        #ban-co .square-2b8ce img { transition: none; }
    }
</style>
<script>
window.initBoardClickInteraction = function (board, game, config) {
    const element = document.getElementById('ban-co');
    board.applyTheme = function (boardTheme, pieceTheme) {
        config.boardTheme = boardTheme;
        config.pieceTheme = pieceTheme;
        element.querySelectorAll('.board-1ef78').forEach(el => {
            el.style.backgroundImage = `url("${boardTheme}")`;
        });
        element.querySelectorAll('img[data-piece]').forEach(image => {
            image.src = pieceTheme.replace('{piece}', image.dataset.piece);
        });
        captured?.update();
        paint();
    };
    let captured = null;
    // Render once, then slide the actual destination image. No flying clones.
    const originalPosition = board.position;
    let sliding = [];
    board.position = function (position) {
        if (arguments.length === 0) return originalPosition.call(board);
        if (position === 'fen') return originalPosition.call(board, position);
        const before = originalPosition.call(board);
        const rects = {};
        Object.keys(before).forEach(name => {
            const image = square(name)?.querySelector('img');
            if (image) rects[name] = image.getBoundingClientRect();
        });
        // Repeated status/snap callbacks often request the same position.
        // Avoid replacing an image while its slide is still running.
        const fen = typeof position === 'string' ? position.split(' ')[0] : null;
        if (fen && fen === originalPosition.call(board, 'fen')) return;
        if (typeof position === 'object' && JSON.stringify(position) === JSON.stringify(before)) return;
        sliding.forEach(animation => animation.cancel());
        sliding = [];
        const result = originalPosition.call(board, position, false);
        const after = originalPosition.call(board);
        paint();
        const sources = Object.keys(before).filter(name => before[name] !== after[name]);
        Object.keys(after).filter(name => after[name] !== before[name]).forEach(target => {
            const source = sources.find(name => before[name] === after[target] && rects[name]);
            if (!source) return;
            sources.splice(sources.indexOf(source), 1);
            const image = square(target)?.querySelector('img');
            if (!image) return;
            const end = image.getBoundingClientRect();
            const cell = square(target);
            cell.style.zIndex = '4';
            // Glide with a soft ease-out, a small lift mid-flight, and a gold trail glow.
            const animation = image.animate([
                { translate: `${rects[source].left - end.left}px ${rects[source].top - end.top}px`,
                  scale: '1.12', filter: 'drop-shadow(0 8px 6px rgba(0,0,0,.5)) drop-shadow(0 0 12px rgba(255,215,0,.9))' },
                { translate: '0px 0px', scale: '1', filter: 'drop-shadow(0 0 0 rgba(255,215,0,0))' }
            ], { duration: 180, easing: 'cubic-bezier(.22, .8, .3, 1)' });
            sliding.push(animation);
            const cleanup = () => { cell.style.zIndex = ''; };
            animation.onfinish = cleanup;
            animation.oncancel = cleanup;
        });
        return result;
    };
    let selected = null;
    let selectedFen = null;
    let hovered = null;
    element.classList.add('click-board');
    function square(name) { return element.querySelector('.square-' + name); }

    /* ---------- Last-move arrow (SVG overlay) ---------- */
    const SVG_NS = 'http://www.w3.org/2000/svg';
    let arrowLayer = null;

    function ensureArrowLayer() {
        if (arrowLayer && arrowLayer.isConnected) return arrowLayer;
        if (getComputedStyle(element).position === 'static') element.style.position = 'relative';
        arrowLayer = document.createElementNS(SVG_NS, 'svg');
        arrowLayer.setAttribute('class', 'click-arrow-layer');
        arrowLayer.setAttribute('aria-hidden', 'true');
        arrowLayer.innerHTML =
            '<defs>' +
              '<linearGradient id="clickArrowRed" x1="0" y1="0" x2="0" y2="1">' +
                '<stop offset="0" style="stop-color: var(--xq-arrow-red-1)"/>' +
                '<stop offset=".45" style="stop-color: var(--xq-arrow-red-2)"/>' +
                '<stop offset="1" style="stop-color: var(--xq-arrow-red-3)"/>' +
              '</linearGradient>' +
              '<linearGradient id="clickArrowBlack" x1="0" y1="0" x2="0" y2="1">' +
                '<stop offset="0" style="stop-color: var(--xq-arrow-black-1)"/>' +
                '<stop offset=".45" style="stop-color: var(--xq-arrow-black-2)"/>' +
                '<stop offset="1" style="stop-color: var(--xq-arrow-black-3)"/>' +
              '</linearGradient>' +
            '</defs>';
        element.appendChild(arrowLayer);
        return arrowLayer;
    }

    function clearArrow() {
        if (!arrowLayer || !arrowLayer.isConnected) return;
        arrowLayer.querySelectorAll('.click-arrow').forEach(el => el.remove());
        arrowLayer.dataset.key = '';
    }

    // The last move and the side that made it ('r' | 'b').
    // game.history() is empty after game.load() (e.g. an opponent's move arriving over the
    // socket), so when it has nothing we fall back to the move list kypho keeps.
    function lastMove() {
        let move, turn;
        if (board.isReviewing) {
            move = board.reviewMove;
            turn = (board.reviewFen || '').split(' ')[1];
        } else {
            const h = game.history({ verbose: true });
            turn = game.turn();
            const kyphoInSync = board.reviewFen &&
                board.reviewFen.split(' ')[0] === game.fen().split(' ')[0];
            move = h.length ? h[h.length - 1] : (kyphoInSync ? board.reviewMove : null);
        }
        if (!move) return null;
        // The side to move did NOT make the last move, so the mover is the opposite colour.
        return { move, color: move.color || (turn === 'r' ? 'b' : 'r') };
    }

    function arrowGeometry(last, base, sx, sy) {
        const from = square(last.from);
        const to = square(last.to);
        if (!from || !to) return null;
        const center = el => {
            const r = el.getBoundingClientRect();
            return {
                x: (r.left - base.left + r.width / 2) * sx - element.clientLeft,
                y: (r.top - base.top + r.height / 2) * sy - element.clientTop,
                size: r.width * sx
            };
        };
        const a = center(from);
        const b = center(to);
        const dx = b.x - a.x;
        const dy = b.y - a.y;
        const dist = Math.hypot(dx, dy);
        if (!b.size || dist < 1) return null;
        return { a, b, dx, dy, dist, cell: b.size };
    }

    function arrowGroup(g, color) {
        const { a, dx, dy, dist, cell } = g;
        const f = n => n.toFixed(2);
        // Start just off the vacated bead, stop at the edge of the moved piece.
        const ux = dx / dist;
        const uy = dy / dist;
        const start = cell * 0.13;
        const end = dist - cell * 0.46;
        const length = Math.max(end - start, cell * 0.28);
        const headLen = Math.min(cell * 0.38, length * 0.62);
        const w = cell * 0.085;     // half shaft width
        const h = cell * 0.21;      // half head width
        const neck = length - headLen;
        const angle = Math.atan2(dy, dx) * 180 / Math.PI;
        const x0 = a.x + ux * start;
        const y0 = a.y + uy * start;

        const body = [
            [0, -w * 0.55], [neck, -w], [neck, -h], [length, 0],
            [neck, h], [neck, w], [0, w * 0.55]
        ].map(p => f(p[0]) + ',' + f(p[1])).join(' ');
        const shaftGloss = [
            [length * 0.03, -w * 0.5], [neck, -w * 0.78], [neck, -w * 0.12], [length * 0.03, -w * 0.12]
        ].map(p => f(p[0]) + ',' + f(p[1])).join(' ');
        const headGloss = [
            [neck + headLen * 0.06, -h * 0.62], [neck + headLen * 0.72, -h * 0.06], [neck + headLen * 0.06, -h * 0.06]
        ].map(p => f(p[0]) + ',' + f(p[1])).join(' ');
        const sw = f(cell * 0.032);

        const group = document.createElementNS(SVG_NS, 'g');
        group.setAttribute('class', 'click-arrow ' +
            (color === 'b' ? 'click-arrow--black' : 'click-arrow--red'));
        group.setAttribute('transform', `translate(${f(x0)} ${f(y0)}) rotate(${f(angle)})`);
        group.innerHTML =
            '<g class="click-arrow__inner">' +
              `<polygon class="click-arrow__body" points="${body}" stroke-width="${sw}"/>` +
              `<polygon class="click-arrow__rim" points="${body}" stroke-width="${f(cell * 0.012)}"/>` +
              `<polygon class="click-arrow__gloss" points="${shaftGloss}"/>` +
              `<polygon class="click-arrow__gloss" points="${headGloss}"/>` +
            '</g>';
        return group;
    }

    function drawArrow(last) {
        const base = element.getBoundingClientRect();
        if (!base.width || !base.height) return clearArrow();

        // Normalise away hover scaling so coordinates stay stable.
        const sx = element.offsetWidth / base.width;
        const sy = element.offsetHeight / base.height;
        const g = arrowGeometry(last.move, base, sx, sy);
        if (!g) return clearArrow();

        const layer = ensureArrowLayer();
        layer.setAttribute('viewBox', `0 0 ${element.clientWidth} ${element.clientHeight}`);

        const key = [last.move.from, last.move.to, last.color,
            Math.round(g.a.x), Math.round(g.a.y), Math.round(g.b.x), Math.round(g.b.y)].join('|');
        if (layer.dataset.key === key && layer.querySelector('.click-arrow')) return;
        layer.dataset.key = key;
        layer.querySelectorAll('.click-arrow').forEach(el => el.remove());
        layer.appendChild(arrowGroup(g, last.color));
    }

    // Same rule as the click handler: may this piece be picked up right now?
    function canPick(name) {
        if (board.isReviewing || config.clickMovesEnabled === false) return false;
        const position = board.position();
        const piece = position[name];
        return !!piece
            && (!config.onDragStart || config.onDragStart(name, piece, position, board.orientation()) !== false)
            && game.moves({ square: name, verbose: true }).length > 0;
    }

    // Checked on hover so it follows turn changes without needing a repaint.
    function markMovable() {
        element.querySelectorAll('.click-movable').forEach(el => el.classList.remove('click-movable'));
        if (hovered && canPick(hovered)) square(hovered)?.classList.add('click-movable');
    }

    function paint() {
        captured?.update();
        if (board.isReviewing || selectedFen !== game.fen()) selected = null;
        element.querySelectorAll('.square-2b8ce').forEach(el => {
            el.classList.remove('click-selected', 'click-target', 'click-last-from', 'click-last-to');
        });
        const last = lastMove();
        if (last) {
            square(last.move.from)?.classList.add('click-last-from');
            square(last.move.to)?.classList.add('click-last-to');
            drawArrow(last);
        } else {
            clearArrow();
        }
        markMovable();
        // The selected piece's image, previewed on the hovered destination.
        const ghost = selected && square(selected)?.querySelector('img');
        if (ghost) element.style.setProperty('--xq-ghost', `url("${ghost.src}")`);
        else element.style.removeProperty('--xq-ghost');
        if (selected) {
            square(selected)?.classList.add('click-selected');
            game.moves({ square: selected, verbose: true }).forEach(move => {
                square(move.to)?.classList.add('click-target');
            });
        }
    }
    element.addEventListener('click', function (event) {
        if (board.isReviewing || config.clickMovesEnabled === false) return;
        if (sliding.some(animation => animation.playState === 'running')) return;
        const cell = event.target.closest('[data-square]');
        if (!cell || !element.contains(cell)) return;
        const target = cell.dataset.square;
        if (selectedFen !== game.fen()) selected = null;
        if (selected === target) { selected = null; paint(); return; }
        if (selected) {
            const position = board.position();
            const allowed = !config.onDragStart || config.onDragStart(selected, position[selected], position, board.orientation()) !== false;
            const legal = game.moves({ square: selected, verbose: true }).some(move => move.to === target);
            if (allowed && legal) {
                const source = selected;
                selected = null;
                if (config.onDrop(source, target) !== 'snapback') {
                    board.position(game.fen(), false);
                    if (config.onSnapEnd) config.onSnapEnd();
                }
                paint();
                return;
            }
        }
        selected = null;
        if (canPick(target)) {
            selected = target;
            selectedFen = game.fen();
        }
        paint();
    });
    element.addEventListener('pointerover', function (event) {
        const cell = event.target.closest('[data-square]');
        hovered = cell ? cell.dataset.square : null;
        markMovable();
    });
    element.addEventListener('pointerleave', function () {
        hovered = null;
        markMovable();
    });
    // Ignore mutations caused by the arrow overlay itself, otherwise drawing loops forever.
    new MutationObserver(mutations => {
        if (arrowLayer && mutations.every(m => arrowLayer.contains(m.target))) return;
        paint();
    }).observe(element, { childList: true, subtree: true });
    // Keep the arrow aligned when the board is resized.
    let resizeFrame = 0;
    window.addEventListener('resize', () => {
        cancelAnimationFrame(resizeFrame);
        resizeFrame = requestAnimationFrame(paint);
    });
    // Lets kypho.js repaint after it updates the move list for an unchanged position.
    board.refreshArrows = paint;
    captured = window.initCapturedPieces(board, element, config);
    paint();
};
</script>
