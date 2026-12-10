/*!
 * coup.js — Cờ úp (揭棋, Jieqi / "mysterious xiangqi") for cotuong.top
 *
 * Built on the same conventions as xiangqi.js and xiangqiboard.js:
 *   - squares are "a0".."i9" (files a-i, rank 0 = Red's back rank)
 *   - piece letters k a b n r c p (lower case = type, colour kept separately)
 *   - fen() returns a plain xiangqi FEN that Xiangqiboard can render
 *
 * Rules implemented
 *   1. Both generals start face-up on e0 / e9. The other 15 pieces of each side are shuffled
 *      and placed face-down on the 15 normal starting squares of that side.
 *   2. A face-down piece moves like the piece that normally starts on its square
 *      (e.g. the piece on b2 moves like a cannon). It turns face-up the moment it moves,
 *      and from then on moves as what it really is.
 *   3. Face-up advisors and elephants are free: advisors may leave the palace and
 *      elephants may cross the river (the elephant eye rule still applies).
 *   4. Face-up soldiers follow the normal soldier rule for their colour.
 *   5. A captured face-down piece is turned over and shown in the capture ledger.
 *   6. Check, checkmate, "flying generals" and "no legal move = loss" are as in xiangqi.
 *      120 half-moves without a capture or a reveal is a draw.
 *
 * Board rendering: Xiangqiboard only knows the 14 normal piece codes, so fen() shows each
 * face-down piece as the piece it currently moves like, and CoUp.attachBoard() paints the
 * back of a piece over those squares (MutationObserver, so it survives every re-render,
 * theme change and animation done by the board or boardClickInteraction).
 */
(function (global) {
    "use strict";

    var RED = "r";
    var BLACK = "b";
    var COLS = "abcdefghi";
    var START_FEN =
        "rnbakabnr/9/1c5c1/p1p1p1p1p/9/9/P1P1P1P1P/1C5C1/9/RNBAKABNR";
    var POOL = [
        "r",
        "r",
        "n",
        "n",
        "b",
        "b",
        "a",
        "a",
        "c",
        "c",
        "p",
        "p",
        "p",
        "p",
        "p",
    ];
    var VALUES = { k: 0, r: 9, c: 4.5, n: 4, b: 2, a: 2, p: 1 };
    var DRAW_HALF_MOVES = 120;
    var ORTHO = [
        [1, 0],
        [-1, 0],
        [0, 1],
        [0, -1],
    ];
    var DIAG = [
        [1, 1],
        [1, -1],
        [-1, 1],
        [-1, -1],
    ];
    var KNIGHT = [
        [1, 2, 0, 1],
        [-1, 2, 0, 1],
        [1, -2, 0, -1],
        [-1, -2, 0, -1],
        [2, 1, 1, 0],
        [2, -1, 1, 0],
        [-2, 1, -1, 0],
        [-2, -1, -1, 0],
    ];

    // ------------------------------------------------------------------ helpers
    function idx(file, rank) {
        return rank * 9 + file;
    }
    function fileOf(i) {
        return i % 9;
    }
    function rankOf(i) {
        return (i - (i % 9)) / 9;
    }
    function onBoard(f, r) {
        return f >= 0 && f < 9 && r >= 0 && r < 10;
    }
    function sqName(i) {
        return COLS.charAt(fileOf(i)) + rankOf(i);
    }
    function sqIndex(name) {
        if (typeof name !== "string" || !/^[a-i][0-9]$/.test(name)) return -1;
        return idx(COLS.indexOf(name.charAt(0)), +name.charAt(1));
    }
    function swap(c) {
        return c === RED ? BLACK : RED;
    }
    function inPalace(color, f, r) {
        return f >= 3 && f <= 5 && (color === RED ? r <= 2 : r >= 7);
    }
    function crossed(color, r) {
        return color === RED ? r >= 5 : r <= 4;
    }
    function letter(color, type) {
        return color === RED ? type.toUpperCase() : type;
    }

    function randomInt(n) {
        if (global.crypto && global.crypto.getRandomValues) {
            var buf = new Uint32Array(1);
            var limit = Math.floor(0x100000000 / n) * n;
            do {
                global.crypto.getRandomValues(buf);
            } while (buf[0] >= limit);
            return buf[0] % n;
        }
        return Math.floor(Math.random() * n);
    }
    function shuffle(list) {
        var a = list.slice();
        for (var i = a.length - 1; i > 0; i--) {
            var j = randomInt(i + 1);
            var t = a[i];
            a[i] = a[j];
            a[j] = t;
        }
        return a;
    }

    // The role (movement) of each starting square, e.g. SLOT[idx('b',2)] = 'c'.
    var SLOT = (function () {
        var slot = new Array(90).fill(null);
        START_FEN.split("/").forEach(function (row, n) {
            var rank = 9 - n,
                f = 0;
            row.split("").forEach(function (ch) {
                if (/\d/.test(ch)) {
                    f += +ch;
                    return;
                }
                slot[idx(f, rank)] = ch.toLowerCase();
                f++;
            });
        });
        return slot;
    })();

    // ------------------------------------------------------------------ engine
    function CoUp(state) {
        if (!(this instanceof CoUp)) return new CoUp(state);
        this.reset();
        if (state) this.load(state);
    }

    CoUp.RED = RED;
    CoUp.BLACK = BLACK;
    CoUp.VALUES = VALUES;
    CoUp.SQUARES = (function () {
        var s = [];
        for (var i = 0; i < 90; i++) s.push(sqName(i));
        return s;
    })();

    var P = CoUp.prototype;

    /** New game with a fresh random deal. */
    P.reset = function () {
        var board = new Array(90).fill(null);
        var decks = { r: shuffle(POOL), b: shuffle(POOL) };
        for (var i = 0; i < 90; i++) {
            if (!SLOT[i]) continue;
            var color = rankOf(i) <= 4 ? RED : BLACK;
            if (SLOT[i] === "k") {
                board[i] = { color: color, type: "k", hidden: false };
            } else {
                board[i] = {
                    color: color,
                    type: decks[color].pop(),
                    hidden: true,
                };
            }
        }
        this._board = board;
        this._turn = RED;
        this._half = 0;
        this._full = 1;
        this._captured = { r: [], b: [] }; // pieces LOST by each colour
        this._history = []; // verbose moves
        this._undo = []; // snapshots before each move
        this._result = null; // {winner, reason} once resigned
        return this;
    };

    // ---- state (de)serialisation: JSON-friendly, keeps the secret identities
    P.exportState = function () {
        return {
            v: 1,
            board: this._board.map(function (p) {
                return p ? letter(p.color, p.type) + (p.hidden ? "?" : "") : "";
            }),
            turn: this._turn,
            half: this._half,
            full: this._full,
            captured: JSON.parse(JSON.stringify(this._captured)),
            history: JSON.parse(JSON.stringify(this._history)),
            result: this._result ? Object.assign({}, this._result) : null,
        };
    };

    P.load = function (state) {
        if (typeof state === "string") {
            try {
                state = JSON.parse(state);
            } catch (e) {
                return false;
            }
        }
        if (!state || !Array.isArray(state.board) || state.board.length !== 90)
            return false;
        var board = state.board.map(function (code) {
            if (!code) return null;
            var ch = code.charAt(0);
            return {
                color: ch === ch.toUpperCase() ? RED : BLACK,
                type: ch.toLowerCase(),
                hidden: code.charAt(1) === "?",
            };
        });
        this._board = board;
        this._turn = state.turn === BLACK ? BLACK : RED;
        this._half = state.half | 0;
        this._full = Math.max(1, state.full | 0);
        this._captured = state.captured || { r: [], b: [] };
        this._history = state.history || [];
        this._undo = [];
        this._result = state.result || null;
        return true;
    };

    P._snapshot = function () {
        return {
            board: this._board.map(function (p) {
                return p
                    ? { color: p.color, type: p.type, hidden: p.hidden }
                    : null;
            }),
            turn: this._turn,
            half: this._half,
            full: this._full,
            captured: {
                r: this._captured.r.slice(),
                b: this._captured.b.slice(),
            },
            result: this._result,
        };
    };

    // ---- queries
    P.turn = function () {
        return this._turn;
    };

    /** Movement role of the piece on index i ('c' for a face-down piece on b2, ...). */
    P._role = function (i) {
        var p = this._board[i];
        if (!p) return null;
        return p.hidden ? SLOT[i] : p.type;
    };

    /** Public view of a square: {color, hidden, role, type?}. type is only given face-up. */
    P.get = function (square) {
        var i = sqIndex(square);
        var p = i < 0 ? null : this._board[i];
        if (!p) return null;
        var out = { color: p.color, hidden: p.hidden, role: this._role(i) };
        if (!p.hidden) out.type = p.type;
        return out;
    };

    P.isHidden = function (square) {
        var i = sqIndex(square);
        return i >= 0 && !!this._board[i] && this._board[i].hidden;
    };

    P.hiddenSquares = function (color) {
        var out = [];
        for (var i = 0; i < 90; i++) {
            var p = this._board[i];
            if (p && p.hidden && (!color || p.color === color))
                out.push(sqName(i));
        }
        return out;
    };

    /**
     * Identities still face-down for a colour, as counts {r:2, n:1, ...}.
     * Public knowledge: it is the starting set minus everything already turned over.
     */
    P.unknownPool = function (color) {
        var counts = {};
        POOL.forEach(function (t) {
            counts[t] = (counts[t] || 0) + 1;
        });
        this._board.forEach(function (p) {
            if (p && p.color === color && !p.hidden && p.type !== "k")
                counts[p.type]--;
        });
        this._captured[color].forEach(function (c) {
            counts[c.type]--;
        });
        // pieces captured while hidden were revealed by the capture: already subtracted above
        Object.keys(counts).forEach(function (t) {
            if (counts[t] <= 0) delete counts[t];
        });
        return counts;
    };

    /** Expected value of a face-down piece of `color`, from the public pool. */
    P.expectedHiddenValue = function (color) {
        var pool = this.unknownPool(color),
            sum = 0,
            n = 0;
        Object.keys(pool).forEach(function (t) {
            sum += VALUES[t] * pool[t];
            n += pool[t];
        });
        return n ? sum / n : 0;
    };

    /** Pieces lost by `color`, in capture order: [{type, wasHidden, square}] */
    P.captured = function (color) {
        return color
            ? this._captured[color].slice()
            : { r: this._captured.r.slice(), b: this._captured.b.slice() };
    };

    /** Xiangqiboard-compatible position object (face-down pieces shown by their role). */
    P.position = function () {
        var pos = {};
        for (var i = 0; i < 90; i++) {
            var p = this._board[i];
            if (p) pos[sqName(i)] = p.color + this._role(i).toUpperCase();
        }
        return pos;
    };

    /** Plain xiangqi FEN of the visible board (face-down pieces shown by their role). */
    P.fen = function () {
        var rows = [];
        for (var r = 9; r >= 0; r--) {
            var row = "",
                empty = 0;
            for (var f = 0; f < 9; f++) {
                var i = idx(f, r),
                    p = this._board[i];
                if (!p) {
                    empty++;
                    continue;
                }
                if (empty) {
                    row += empty;
                    empty = 0;
                }
                row += letter(p.color, this._role(i));
            }
            if (empty) row += empty;
            rows.push(row);
        }
        return (
            rows.join("/") +
            " " +
            this._turn +
            " - - " +
            this._half +
            " " +
            this._full
        );
    };

    /** FEN with face-down pieces written as X / x (identities not included). */
    P.publicFen = function () {
        var fen = this.fen().split(" ");
        var b = this._board,
            k = 0;
        var placement = fen[0].replace(/[a-zA-Z]/g, function (ch) {
            // walk the board in FEN order to find the matching square
            while (true) {
                var n = k++,
                    r = 9 - Math.floor(n / 9),
                    f = n % 9,
                    p = b[idx(f, r)];
                if (p) return p.hidden ? (p.color === RED ? "X" : "x") : ch;
            }
        });
        fen[0] = placement;
        return fen.join(" ");
    };

    // ---- move generation
    P._pseudo = function (from, out) {
        var b = this._board,
            p = b[from];
        var color = p.color,
            role = this._role(from);
        var f0 = fileOf(from),
            r0 = rankOf(from),
            fwd = color === RED ? 1 : -1;
        function add(to) {
            var q = b[to];
            if (!q || q.color !== color) out.push([from, to]);
        }
        var d, f, r, i, k;
        switch (role) {
            case "k":
                for (d = 0; d < 4; d++) {
                    f = f0 + ORTHO[d][0];
                    r = r0 + ORTHO[d][1];
                    if (onBoard(f, r) && inPalace(color, f, r)) add(idx(f, r));
                }
                break;
            case "a":
                for (d = 0; d < 4; d++) {
                    f = f0 + DIAG[d][0];
                    r = r0 + DIAG[d][1];
                    if (!onBoard(f, r)) continue;
                    if (p.hidden && !inPalace(color, f, r)) continue;
                    add(idx(f, r));
                }
                break;
            case "b":
                for (d = 0; d < 4; d++) {
                    f = f0 + 2 * DIAG[d][0];
                    r = r0 + 2 * DIAG[d][1];
                    if (!onBoard(f, r)) continue;
                    if (p.hidden && crossed(color, r)) continue;
                    if (b[idx(f0 + DIAG[d][0], r0 + DIAG[d][1])]) continue; // elephant eye
                    add(idx(f, r));
                }
                break;
            case "n":
                for (d = 0; d < 8; d++) {
                    var m = KNIGHT[d];
                    f = f0 + m[0];
                    r = r0 + m[1];
                    if (!onBoard(f, r)) continue;
                    if (b[idx(f0 + m[2], r0 + m[3])]) continue; // horse leg
                    add(idx(f, r));
                }
                break;
            case "r":
                for (d = 0; d < 4; d++) {
                    for (k = 1; ; k++) {
                        f = f0 + ORTHO[d][0] * k;
                        r = r0 + ORTHO[d][1] * k;
                        if (!onBoard(f, r)) break;
                        i = idx(f, r);
                        add(i);
                        if (b[i]) break;
                    }
                }
                break;
            case "c":
                for (d = 0; d < 4; d++) {
                    var screen = false;
                    for (k = 1; ; k++) {
                        f = f0 + ORTHO[d][0] * k;
                        r = r0 + ORTHO[d][1] * k;
                        if (!onBoard(f, r)) break;
                        i = idx(f, r);
                        if (!screen) {
                            if (!b[i]) add(i);
                            else screen = true;
                        } else if (b[i]) {
                            if (b[i].color !== color) out.push([from, i]);
                            break;
                        }
                    }
                }
                break;
            case "p":
                if (onBoard(f0, r0 + fwd)) add(idx(f0, r0 + fwd));
                if (crossed(color, r0)) {
                    if (onBoard(f0 - 1, r0)) add(idx(f0 - 1, r0));
                    if (onBoard(f0 + 1, r0)) add(idx(f0 + 1, r0));
                }
                break;
        }
        return out;
    };

    P._kingIndex = function (color) {
        for (var i = 0; i < 90; i++) {
            var p = this._board[i];
            if (p && p.color === color && p.type === "k") return i;
        }
        return -1;
    };

    /** Squares (indices) of `byColor` pieces that attack index `target`. */
    P._attackers = function (target, byColor) {
        var out = [],
            moves = [];
        for (var i = 0; i < 90; i++) {
            var p = this._board[i];
            if (!p || p.color !== byColor) continue;
            moves.length = 0;
            this._pseudo(i, moves);
            for (var m = 0; m < moves.length; m++) {
                if (moves[m][1] === target) {
                    out.push(i);
                    break;
                }
            }
        }
        return out;
    };

    P._isAttacked = function (target, byColor) {
        var moves = [];
        for (var i = 0; i < 90; i++) {
            var p = this._board[i];
            if (!p || p.color !== byColor) continue;
            moves.length = 0;
            this._pseudo(i, moves);
            for (var m = 0; m < moves.length; m++)
                if (moves[m][1] === target) return true;
        }
        return false;
    };

    P._generalsFace = function () {
        var rk = this._kingIndex(RED),
            bk = this._kingIndex(BLACK);
        if (rk < 0 || bk < 0 || fileOf(rk) !== fileOf(bk)) return false;
        for (var i = rk + 9; i < bk; i += 9) if (this._board[i]) return false;
        return true;
    };

    P._kingSafe = function (color) {
        var k = this._kingIndex(color);
        if (k < 0) return false;
        return !this._generalsFace() && !this._isAttacked(k, swap(color));
    };

    // Legality never depends on what a face-down piece really is (only on occupancy),
    // so testing a move here does not leak hidden information.
    P._legal = function (color) {
        var out = [],
            pseudo = [],
            b = this._board;
        for (var i = 0; i < 90; i++) {
            var p = b[i];
            if (!p || p.color !== color) continue;
            pseudo.length = 0;
            this._pseudo(i, pseudo);
            for (var m = 0; m < pseudo.length; m++) {
                var from = pseudo[m][0],
                    to = pseudo[m][1];
                var cap = b[to];
                b[to] = p;
                b[from] = null;
                var ok = this._kingSafe(color);
                b[from] = p;
                b[to] = cap;
                if (ok) out.push([from, to]);
            }
        }
        return out;
    };

    P._describe = function (from, to) {
        var p = this._board[from],
            q = this._board[to];
        var flags = (q ? "c" : "n") + (p.hidden ? "u" : "");
        return {
            color: p.color,
            from: sqName(from),
            to: sqName(to),
            piece: this._role(from), // what it moves like (true type is learnt on the move)
            hidden: p.hidden,
            captured: q ? (q.hidden ? undefined : q.type) : undefined,
            capturedHidden: q ? q.hidden : false,
            flags: flags,
        };
    };

    /**
     * moves()                       -> ['b2-e2', ...]
     * moves({verbose:true})         -> [{from, to, piece, flags, ...}]
     * moves({square:'b2', ...})     -> only moves of that piece
     */
    P.moves = function (options) {
        options = options || {};
        if (this.game_over()) return [];
        var list = this._legal(this._turn);
        if (options.square) {
            var s = sqIndex(options.square);
            list = list.filter(function (m) {
                return m[0] === s;
            });
        }
        var self = this;
        return list.map(function (m) {
            return options.verbose
                ? self._describe(m[0], m[1])
                : sqName(m[0]) + "-" + sqName(m[1]);
        });
    };

    /** Plays a move ({from,to}, 'b2-e2' or 'b2e2'). Returns the verbose move or null. */
    P.move = function (mv) {
        if (typeof mv === "string") {
            var m = mv.replace(/[^a-i0-9]/g, "");
            mv = { from: m.slice(0, 2), to: m.slice(2, 4) };
        }
        if (!mv || this.game_over()) return null;
        var from = sqIndex(mv.from),
            to = sqIndex(mv.to);
        var legal = this._legal(this._turn).some(function (x) {
            return x[0] === from && x[1] === to;
        });
        if (!legal) return null;

        var b = this._board,
            p = b[from],
            q = b[to];
        var record = this._describe(from, to);
        this._undo.push(this._snapshot());

        if (q) {
            this._captured[q.color].push({
                type: q.type,
                wasHidden: q.hidden,
                square: record.to,
            });
            record.captured = q.type; // a captured face-down piece is turned over
        }
        if (p.hidden) {
            p.hidden = false;
            record.revealed = p.type;
        }
        record.piece = p.type;
        b[to] = p;
        b[from] = null;

        this._half = q || record.revealed ? 0 : this._half + 1;
        if (this._turn === BLACK) this._full++;
        this._turn = swap(this._turn);
        record.check = this.in_check();
        this._history.push(record);
        return Object.assign({}, record);
    };

    P.undo = function () {
        var snap = this._undo.pop();
        if (!snap) return null;
        var last = this._history.pop();
        this._board = snap.board;
        this._turn = snap.turn;
        this._half = snap.half;
        this._full = snap.full;
        this._captured = snap.captured;
        this._result = snap.result;
        return last || null;
    };

    P.canUndo = function () {
        return this._undo.length > 0;
    };

    P.history = function (options) {
        var h = this._history;
        if (options && options.verbose)
            return h.map(function (m) {
                return Object.assign({}, m);
            });
        return h.map(function (m) {
            return m.from + "-" + m.to;
        });
    };

    P.in_check = function () {
        var k = this._kingIndex(this._turn);
        return k >= 0 && this._isAttacked(k, swap(this._turn));
    };
    P._noMoves = function () {
        return this._legal(this._turn).length === 0;
    };
    P.in_checkmate = function () {
        return !this._result && this.in_check() && this._noMoves();
    };
    // In xiangqi a player with no legal move (but not in check) also loses.
    P.in_stalemate = function () {
        return !this._result && !this.in_check() && this._noMoves();
    };
    P.in_draw = function () {
        return !this._result && this._half >= DRAW_HALF_MOVES;
    };

    P.resign = function (color) {
        if (this.game_over()) return false;
        this._undo.push(this._snapshot());
        this._history.push({
            color: color || this._turn,
            resign: true,
            from: null,
            to: null,
            flags: "x",
        });
        this._result = { winner: swap(color || this._turn), reason: "resign" };
        return true;
    };

    P.game_over = function () {
        return (
            !!this._result || this._half >= DRAW_HALF_MOVES || this._noMoves()
        );
    };

    /** {winner: 'r'|'b'|null, reason: 'checkmate'|'stalemate'|'draw'|'resign'} or null. */
    P.result = function () {
        if (this._result) return Object.assign({}, this._result);
        if (this._half >= DRAW_HALF_MOVES)
            return { winner: null, reason: "draw" };
        if (this._noMoves()) {
            return {
                winner: swap(this._turn),
                reason: this.in_check() ? "checkmate" : "stalemate",
            };
        }
        return null;
    };

    // ------------------------------------------------------------------ bot
    /**
     * A light, honest bot: it never looks at face-down identities. Hidden pieces are
     * valued at the average of their side's public unknown pool.
     * level 1 = casual (noisy), 2 = careful.
     */
    CoUp.bestMove = function (game, level) {
        level = level || 2;
        var color = game._turn,
            opp = swap(color),
            b = game._board;
        var legal = game._legal(color);
        if (!legal.length) return null;
        var hiddenValue = {
            r: game.expectedHiddenValue(RED),
            b: game.expectedHiddenValue(BLACK),
        };
        function value(i) {
            var p = b[i];
            if (!p) return 0;
            return p.hidden
                ? hiddenValue[p.color]
                : p.type === "k"
                  ? 50
                  : VALUES[p.type];
        }
        function cheapest(list) {
            var min = Infinity;
            list.forEach(function (i) {
                min = Math.min(min, value(i));
            });
            return min;
        }
        var best = null,
            bestScore = -Infinity;
        legal.forEach(function (m) {
            var from = m[0],
                to = m[1],
                p = b[from],
                q = b[to];
            var mover = value(from),
                gain = q ? value(to) : 0;
            // Risk where the piece stands now
            var attackedNow = game._attackers(from, opp);
            var riskNow = 0;
            if (attackedNow.length) {
                riskNow = game._attackers(from, color).length
                    ? Math.max(0, mover - cheapest(attackedNow))
                    : mover;
            }
            // Make the move without revealing (identity unknown to the bot)
            b[to] = p;
            b[from] = null;
            var attackers = game._attackers(to, opp);
            var risk = 0;
            if (attackers.length) {
                var defended = game._attackers(to, color).length > 0;
                risk = defended
                    ? Math.max(0, mover - cheapest(attackers))
                    : mover;
            }
            var bonus = 0;
            if (!p.hidden) {
                // only face-up movers: what they threaten is public knowledge
                var ok = game._kingIndex(opp);
                if (ok >= 0 && game._isAttacked(ok, color)) {
                    bonus += 0.6;
                    if (game._legal(opp).length === 0) bonus += 1000;
                }
            } else {
                bonus += 0.35; // turning pieces over develops the game
            }
            b[from] = p;
            b[to] = q;
            var score = gain - risk + riskNow * 0.9 + bonus;
            score += (Math.random() - 0.5) * (level >= 2 ? 0.3 : 1.6);
            if (score > bestScore) {
                bestScore = score;
                best = m;
            }
        });
        return { from: sqName(best[0]), to: sqName(best[1]) };
    };

    // ------------------------------------------------------------------ board mask
    var BACK_CACHE = {};

    // One skin per piece set (colours sampled from public/img/xiangqipieces).
    // rim = [light, mid, dark]; r / b = [face light, face mid, face dark, mark colour].
    var SKINS = {
        cozy: {
            motif: "beads",
            rim: ["#fff1d6", "#ffc861", "#8a4f1c"],
            r: ["#f0906f", "#b4432d", "#6a1c10", "#ffdc92"],
            b: ["#6d4d40", "#2f1c15", "#100705", "#ecd3a6"],
        },
        floral: {
            motif: "petals",
            rim: null,
            scallop: true,
            r: [
                "#ffb7cb",
                "#d9577f",
                "#97234c",
                "#fffaf3",
                "#ffc9d6",
                "#e57f9b",
            ],
            b: [
                "#a9c0f5",
                "#4f6cc0",
                "#233673",
                "#fffaf3",
                "#cbdcff",
                "#7f9ce0",
            ],
        },
        golden: {
            motif: "rays",
            rim: ["#fff6c2", "#f4cc55", "#8a5c0a"],
            r: ["#e0243a", "#a50b22", "#4d0210", "#ffe27c"],
            b: ["#4a5062", "#171a22", "#030406", "#ffe27c"],
        },
        wooden: {
            motif: "grain",
            rim: ["#d9985a", "#8f5523", "#44210a"],
            r: ["#d9694a", "#9c3320", "#571407", "#fbe3b4"],
            b: ["#5a4334", "#291a10", "#0d0603", "#fbe3b4"],
        },
        ocean: {
            motif: "waves",
            rim: ["#ffffff", "#9fe6f5", "#1c6d9c"],
            r: ["#ff9a8e", "#d93a4a", "#7a1022", "#fff3ee"],
            b: ["#2a8fc8", "#0b4f82", "#04203d", "#e8fdff"],
        },
        flame: {
            motif: "flames",
            rim: ["#fff0b0", "#ff7a1a", "#7a0e08"],
            r: ["#ff6a2a", "#c2200a", "#5c0803", "#ffe9a8"],
            b: ["#5a2a1e", "#220806", "#0a0102", "#ffc03a"],
        },
        "do-den": {
            motif: "rings",
            radius: 40,
            rim: ["#f2f4f8", "#a7a7a7", "#4a4a4a"],
            r: ["#eb1e1e", "#c40000", "#7a0000", "#ffffff"],
            b: ["#636363", "#2c2c2c", "#101010", "#e9e9e9"],
        },
        tung: flatSkin(
            "#644d2c",
            ["#cc0000", "#ffeeaa"],
            ["#000000", "#ffeeaa"],
        ),
        co: flatSkin("#ffa54f", ["#d81500", "#ffd9ad"], ["#1a0f08", "#ffa54f"]),
        wikimedia: flatSkin(
            "#eebb55",
            ["#d81500", "#ffe6ac"],
            ["#1a1208", "#eebb55"],
        ),
        quan: flatSkin(
            "#ffd29f",
            ["#d81500", "#ffe6c8"],
            ["#140c06", "#ffd29f"],
        ),
        graphic: flatSkin(
            "#fedaa4",
            ["#cc0000", "#fedaa4"],
            ["#0b0705", "#fedaa4"],
        ),
        traditional: flatSkin(
            "#fedaa4",
            ["#cc0000", "#fedaa4"],
            ["#0b0705", "#fedaa4"],
        ),
    };
    function flatSkin(edge, red, black) {
        return {
            motif: "rings",
            rim: [edge, edge, edge],
            r: [red[0], red[0], red[0], red[1]],
            b: [black[0], black[0], black[0], black[1]],
        };
    }

    function around(count, draw) {
        var out = "";
        for (var i = 0; i < count; i++)
            out +=
                '<g transform="rotate(' +
                (360 / count) * i +
                ' 50 50)">' +
                draw(i) +
                "</g>";
        return out;
    }

    // Engraving on the face, behind the "?"
    var MOTIFS = {
        beads: function (c) {
            return (
                around(16, function () {
                    return (
                        '<circle cx="50" cy="17" r="1.7" fill="' +
                        c +
                        '" opacity=".75"/>'
                    );
                }) +
                around(8, function () {
                    return (
                        '<path d="M50 20Q57 33 50 40Q43 33 50 20Z" fill="' +
                        c +
                        '" opacity=".16"/>'
                    );
                })
            );
        },
        petals: function (c) {
            return around(5, function () {
                return (
                    '<path d="M50 50C34 40 33 16 45 15L50 21L55 15C67 16 66 40 50 50Z" fill="' +
                    c +
                    '" opacity=".24"/>'
                );
            });
        },
        rays: function (c) {
            return around(24, function (i) {
                return (
                    '<path d="M48.6 50L50 ' +
                    (i % 2 ? 21 : 14) +
                    'L51.4 50Z" fill="' +
                    c +
                    '" opacity=".34"/>'
                );
            });
        },
        grain: function (c) {
            return [10, 17, 24, 31]
                .map(function (r, i) {
                    return (
                        '<ellipse cx="' +
                        (46 + i) +
                        '" cy="53" rx="' +
                        (r + 3) +
                        '" ry="' +
                        r +
                        '" fill="none" stroke="' +
                        c +
                        '" stroke-width="1.1" opacity=".22"/>'
                    );
                })
                .join("");
        },
        waves: function (c) {
            return [26, 38, 66, 76]
                .map(function (y) {
                    return (
                        '<path d="M12 ' +
                        y +
                        'q9.5-7 19 0t19 0t19 0t19 0" fill="none" stroke="' +
                        c +
                        '" stroke-width="1.8" opacity=".34"/>'
                    );
                })
                .join("");
        },
        flames: function (c) {
            return around(8, function () {
                return (
                    '<path d="M43 29C40 22 49 20 48 11C57 18 60 23 57 29C54 25 52 27 52 31C49 26 46 25 43 29Z" fill="' +
                    c +
                    '" opacity=".38"/>'
                );
            });
        },
        rings: function (c) {
            return (
                '<circle cx="50" cy="50" r="31" fill="none" stroke="' +
                c +
                '" stroke-width="1.2" opacity=".55"/>'
            );
        },
    };

    function backSvg(color, skin, theme) {
        var side = skin[color];
        var mark = side[3];
        var R = skin.radius || 46;
        var rim = skin.rim || [side[4], side[4], side[5]];

        // Outline of the piece: a disc, or the floral set's scalloped blossom.
        function body(fill, dy) {
            var g =
                '<g fill="' +
                fill +
                '" transform="translate(0 ' +
                (dy || 0) +
                ')">';
            if (!skin.scallop)
                return g + '<circle cx="50" cy="50" r="' + R + '"/></g>';
            return (
                g +
                '<circle cx="50" cy="50" r="40"/>' +
                around(10, function () {
                    return '<circle cx="50" cy="15" r="12.5"/>';
                }) +
                "</g>"
            );
        }
        var face = R - 8;

        var svg =
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="200" height="200">' +
            "<defs>" +
            '<linearGradient id="m" x1="0" y1="0" x2="1" y2="1">' +
            '<stop offset="0" stop-color="' +
            rim[0] +
            '"/><stop offset=".5" stop-color="' +
            rim[1] +
            '"/><stop offset="1" stop-color="' +
            rim[2] +
            '"/>' +
            "</linearGradient>" +
            '<radialGradient id="f" cx="38%" cy="30%" r="78%">' +
            '<stop offset="0" stop-color="' +
            side[0] +
            '"/><stop offset=".55" stop-color="' +
            side[1] +
            '"/><stop offset="1" stop-color="' +
            side[2] +
            '"/>' +
            "</radialGradient>" +
            "</defs>" +
            body('#000" fill-opacity=".38', 3) +
            body("url(#m)") +
            '<circle cx="50" cy="50" r="' +
            (face + 2.2) +
            '" fill="' +
            side[2] +
            '"/>' +
            '<circle cx="50" cy="50" r="' +
            face +
            '" fill="url(#f)"/>' +
            "<g" +
            (R === 46
                ? ""
                : ' transform="translate(50 50) scale(.87) translate(-50 -50)"') +
            ">" +
            MOTIFS[skin.motif](mark);

        // The "lock": a dashed ring with four jewels in the board's effect colour.
        svg +=
            "<g>" +
            '<circle cx="50" cy="50" r="33.5" fill="none" stroke="' +
            mark +
            '" stroke-width="1.6" stroke-dasharray="7 6.153" opacity=".85"/>' +
            around(4, function () {
                return (
                    '<path d="M50 11.5L55 16.5L50 21.5L45 16.5Z" fill="' +
                    theme.jewel +
                    '" stroke="' +
                    theme.jewelEdge +
                    '" stroke-width="1.4"/>'
                );
            });
        svg += "</g>";

        // "?" drawn as paths so it looks the same without any particular font.
        var hook = "M39 40C39 26 62 26 62 40C62 49 50 49 50 59";
        svg +=
            '<g fill="none" stroke-linecap="round">' +
            '<path d="' +
            hook +
            '" stroke="' +
            side[2] +
            '" stroke-width="14"/>' +
            '<circle cx="50" cy="72" r="7" fill="' +
            side[2] +
            '"/>' +
            '<path d="' +
            hook +
            '" stroke="' +
            mark +
            '" stroke-width="8.5"/>' +
            '<circle cx="50" cy="72" r="4.6" fill="' +
            mark +
            '"/>' +
            '<path d="M41.5 37C43 31 49 29.5 54 31" stroke="#fff" stroke-width="2.2" opacity=".8"/>' +
            "</g></g>" +
            // glass highlight
            '<ellipse cx="50" cy="28" rx="' +
            (face - 9) +
            '" ry="13" fill="#fff" opacity=".13"/>';

        return svg + "</svg>";
    }

    /** What the page is currently themed as: piece set + the board's effect colours. */
    function currentTheme() {
        var doc = global.document;
        var root = doc && doc.documentElement;
        var style =
            root && global.getComputedStyle
                ? global.getComputedStyle(root)
                : null;
        function cssVar(name, fallback) {
            return (style && style.getPropertyValue(name).trim()) || fallback;
        }
        var input = doc && doc.getElementById("piecesTheme");
        var pieces =
            (root && root.getAttribute("data-pieces-theme")) ||
            (input && input.value) ||
            "cozy";
        return {
            pieces: SKINS.hasOwnProperty(pieces) ? pieces : "cozy",
            jewel: cssVar("--xq-fx-main", "#ffc04f"),
            jewelEdge: cssVar("--xq-fx-hi", "#fff1d0"),
        };
    }

    /**
     * Back of a face-down piece, as an SVG data URI that follows data-pieces-theme (shape,
     * materials) and data-board-theme (jewel colour). color = 'r' | 'b'.
     */
    CoUp.backImage = function (color) {
        var theme = currentTheme();
        var key = [color, theme.pieces, theme.jewel, theme.jewelEdge].join("|");
        if (!BACK_CACHE[key]) {
            BACK_CACHE[key] =
                "data:image/svg+xml;charset=utf-8," +
                encodeURIComponent(backSvg(color, SKINS[theme.pieces], theme));
        }
        return BACK_CACHE[key];
    };

    /**
     * Keeps face-down pieces painted as backs on a Xiangqiboard.
     * options: { element: 'ban-co' | HTMLElement, pieceUrl: fn(code) -> src }
     * Returns { refresh(), flip(square), destroy() }.
     */
    CoUp.attachBoard = function (board, game, options) {
        options = options || {};
        var el =
            typeof options.element === "string" || !options.element
                ? document.getElementById(options.element || "ban-co")
                : options.element;
        var pieceUrl =
            options.pieceUrl ||
            function (code) {
                var base =
                    (document.getElementById("piecesUrl") || {}).value || "";
                var theme =
                    (document.getElementById("piecesTheme") || {}).value ||
                    "co";
                return (
                    base + "/img/xiangqipieces/" + theme + "/" + code + ".svg"
                );
            };
        var busy = false;

        function paint() {
            if (busy || !el) return;
            busy = true;
            el.querySelectorAll("img[data-piece]").forEach(function (img) {
                var cell = img.closest("[data-square]");
                if (!cell || !el.contains(cell)) return;
                var square = cell.getAttribute("data-square");
                var info = game.get(square);
                if (info && info.hidden) {
                    var src = CoUp.backImage(info.color);
                    if (img.getAttribute("src") !== src)
                        img.setAttribute("src", src);
                    if (img.dataset.coupMasked !== info.color) {
                        img.dataset.coupMasked = info.color;
                        img.classList.add("coup-hidden");
                        img.setAttribute("alt", "?");
                    }
                } else if (img.dataset.coupMasked) {
                    delete img.dataset.coupMasked;
                    img.classList.remove("coup-hidden");
                    img.setAttribute("alt", img.dataset.piece);
                    img.setAttribute("src", pieceUrl(img.dataset.piece));
                }
            });
            busy = false;
        }

        var observer = new MutationObserver(paint);
        if (el)
            observer.observe(el, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ["src"],
            });
        // Repaint the backs when the board or piece theme changes.
        var themeObserver = new MutationObserver(paint);
        themeObserver.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ["data-board-theme", "data-pieces-theme"],
        });
        paint();

        return {
            refresh: paint,
            flip: function (square) {
                paint();
                var img = el && el.querySelector(".square-" + square + " img");
                if (!img) return;
                img.classList.remove("coup-flip");
                void img.offsetWidth; // restart the animation
                img.classList.add("coup-flip");
                setTimeout(function () {
                    img.classList.remove("coup-flip");
                }, 700);
            },
            destroy: function () {
                observer.disconnect();
                themeObserver.disconnect();
            },
        };
    };

    if (typeof module !== "undefined" && module.exports) module.exports = CoUp;
    global.CoUp = CoUp;
})(typeof window !== "undefined" ? window : globalThis);
