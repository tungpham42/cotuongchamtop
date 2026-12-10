/*!
 * coup-room.js — Cờ úp (Jieqi) in online rooms and room previews. Needs coup.js.
 *
 * The server keeps the shuffled identities (app/Support/HiddenXiangqi.php) and only sends the
 * public position. CoUpRoom.createGame() wraps that position in the parts of the Xiangqi()
 * interface the room page and the board partials use, so they work unchanged.
 */
(function (global) {
    "use strict";

    function createGame(initialState) {
        var engine = new global.CoUp();
        var resigned = null; // 'red' | 'black'
        var pending = null; // our own move whose piece the server has not turned over yet

        var game = {
            /** Replace the position with a state sent by the server. */
            apply: function (state) {
                engine.load(state);
                resigned = state.resigned || null;
                pending = null;
            },
            ply: function () {
                return engine.history().length;
            },
            isPending: function () {
                return pending !== null;
            },
            resignedSide: function () {
                return resigned;
            },

            // The room page calls load(fen) with server FENs and to resign. Pieces cannot be
            // rebuilt from a FEN here (see apply), so only the resignation marker counts.
            load: function (fen) {
                var m = /resign-(red|black)/.exec(fen || "");
                if (m) resigned = m[1];
                return true;
            },
            fen: function () {
                return engine.fen() + (resigned ? " resign-" + resigned : "");
            },
            turn: function () {
                return engine.turn();
            },
            in_check: function () {
                return engine.in_check();
            },
            in_checkmate: function () {
                return !resigned && engine.in_checkmate();
            },
            in_draw: function () {
                return !resigned && engine.in_draw();
            },
            game_over: function () {
                return !!resigned || engine.game_over();
            },
            moves: function (options) {
                return resigned ? [] : engine.moves(options);
            },
            history: function (options) {
                return engine.history(options);
            },
            move: function (mv) {
                if (resigned) return null;
                var record = engine.move(mv);
                if (!record) return null;
                pending = {
                    to: record.to,
                    reveals: record.hidden,
                    hiddenCapture: record.capturedHidden ? record.color : null,
                };
                record.iccs = record.from + record.to;
                return record;
            },

            // ---- used by the board mask and the capture trays
            get: function (square) {
                var info = engine.get(square);
                if (info && pending && pending.reveals && pending.to === square)
                    info.hidden = true;
                return info;
            },
            /** Piece types each colour has lost: { r: ['n', ...], b: [...] } */
            lost: function () {
                var out = {};
                ["r", "b"].forEach(function (color) {
                    var list = engine.captured(color);
                    // an unrevealed capture of ours is only a placeholder until the server answers
                    if (pending && pending.hiddenCapture && pending.hiddenCapture !== color)
                        list = list.slice(0, -1);
                    out[color] = list.map(function (c) {
                        return c.type;
                    });
                });
                return out;
            },
        };

        game.apply(initialState);
        return game;
    }

    /** Paint the face-down pieces of a static preview board. squares: ['a0', 'b2', ...] */
    function maskPreview(element, squares) {
        var hidden = {};
        squares.forEach(function (s) {
            hidden[s] = true;
        });
        return global.CoUp.attachBoard(
            null,
            {
                // face-down pieces never move, so they are still on their own half
                get: function (square) {
                    return hidden[square]
                        ? { hidden: true, color: +square.charAt(1) <= 4 ? "r" : "b" }
                        : null;
                },
            },
            { element: element },
        );
    }

    /** Mask every board carrying data-coup-hidden="a0,b2,..." as soon as it appears. */
    function watchPreviews() {
        var masks = new WeakMap();
        function scan() {
            document.querySelectorAll("[data-coup-hidden]").forEach(function (el) {
                var current = masks.get(el);
                if (current) return current.refresh();
                var squares = el.getAttribute("data-coup-hidden").split(",").filter(Boolean);
                masks.set(el, maskPreview(el, squares));
            });
        }
        new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });
        scan();
    }

    global.CoUpRoom = {
        createGame: createGame,
        maskPreview: maskPreview,
        watchPreviews: watchPreviews,
    };
})(window);
