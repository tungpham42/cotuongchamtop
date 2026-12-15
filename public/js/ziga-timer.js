/* ==========================================================================
   Ziga-style seat timer  (public/js/ziga-timer.js)  ·  v2, rewritten from scratch

   Self-contained chess clock. It builds its own markup, owns its own clock and
   reads no other timer code (nothing from layouts/partials/timer, nothing from
   Room::hasTimedOut / the server clocks).

   RULE WHEN TIME RUNS OUT
     The side whose clock reaches 0 loses. The side that still has time left
     (remaining > 0) wins. If both clocks are at 0 it is a draw.

   API
     ZigaTimer.init({ room: 'ABC123', seconds: 900, increment: 0 })
         mounts a timer in every  .zg-seat[data-seat="red|black"]  and restores the
         saved clocks of this room (same browser only).

     ZigaTimer.setTurn('red' | 'black' | null, started)
         side to move; null stops both clocks (game over / resigned).
         started=false keeps the clocks frozen until the first move is played.
         Ignored once the clock is over (time up or lock()).

     ZigaTimer.set({ red: 812, black: 900 })     overwrite remaining seconds.
     ZigaTimer.end('red' | 'black' | 'draw')     the result was decided elsewhere
                                                 (e.g. the opponent's browser reported
                                                 a timeout): finish the same way.
     ZigaTimer.lock()                            freeze both clocks for good, no event
                                                 (the game ended by checkmate, resign...).
     ZigaTimer.get()  ->  { red, black, turn, over, result }   (seconds)

   EVENT  document 'zigatimer:timeout'  (fires once per game)
     detail: {
       loser:    'red' | 'black' | null,      side whose clock hit 0 (null: draw / external draw)
       winner:   'red' | 'black' | null,      side with time left (null on a draw)
       result:   'red' | 'black' | 'draw',    who won
       remaining:{ red, black },              seconds left on each clock at that moment
       external: boolean,                     true when it came from end()
       restored: boolean                      true when the page was reloaded after time up
     }
   ========================================================================== */
(function (w, d) {
    "use strict";

    var SIDES = ["red", "black"];
    var SEALS = { red: "帥", black: "將" };
    var TICK_MS = 200;
    var STORE_VERSION = 2;

    var cfg = { room: "", seconds: 900, increment: 0 };

    var left = { red: 0, black: 0 }; // milliseconds left, as of `mark`
    var turn = null; // side whose clock is running, or null
    var mark = 0; // Date.now() when `left` was last brought up to date
    var over = false; // time is up (or locked): terminal until init()
    var outcome = null; // 'red' | 'black' | 'draw' once over
    var announced = false; // 'zigatimer:timeout' already fired for this game
    var handle = null; // setInterval id
    var els = { red: null, black: null };
    var shown = { red: "", black: "" };
    var bound = false;

    /* ---------- helpers ---------- */
    function two(n) {
        return n < 10 ? "0" + n : "" + n;
    }

    function format(ms) {
        var s = Math.max(0, Math.ceil(ms / 1000));
        var h = Math.floor(s / 3600);
        var m = Math.floor((s % 3600) / 60);
        return (h ? h + ":" + two(m) : two(m)) + ":" + two(s % 60);
    }

    function other(side) {
        return side === "red" ? "black" : "red";
    }

    function isSide(v) {
        return v === "red" || v === "black";
    }

    /* Brings `left` up to date: the running side pays for the time since `mark`. */
    function settle() {
        var now = Date.now();
        if (turn && !over)
            left[turn] = Math.max(0, left[turn] - Math.max(0, now - mark));
        mark = now;
    }

    /* The whole rule in one place: remaining > 0 wins, both at 0 is a draw. */
    function decide() {
        var r = left.red > 0;
        var b = left.black > 0;
        if (r && !b) return "red";
        if (b && !r) return "black";
        return "draw";
    }

    function secondsLeft() {
        return {
            red: Math.ceil(left.red / 1000),
            black: Math.ceil(left.black / 1000),
        };
    }

    /* ---------- persistence (per room, per browser) ---------- */
    function storeKey() {
        return "zgtimer2:" + cfg.room;
    }

    function save() {
        if (!cfg.room) return;
        try {
            w.localStorage.setItem(
                storeKey(),
                JSON.stringify({
                    v: STORE_VERSION,
                    red: left.red,
                    black: left.black,
                    turn: turn,
                    over: over,
                    outcome: outcome,
                    at: Date.now(),
                }),
            );
        } catch (e) {
            /* storage blocked: the clock still works, it just forgets on reload */
        }
    }

    function restore() {
        if (!cfg.room) return;
        try {
            var raw = w.localStorage.getItem(storeKey());
            if (!raw) return;
            var s = JSON.parse(raw);
            if (
                !s ||
                s.v !== STORE_VERSION ||
                typeof s.red !== "number" ||
                typeof s.black !== "number"
            )
                return;
            left.red = Math.max(0, s.red);
            left.black = Math.max(0, s.black);
            if (s.over) {
                over = true;
                if (
                    s.outcome === "red" ||
                    s.outcome === "black" ||
                    s.outcome === "draw"
                ) {
                    outcome = s.outcome; // time was up: announced again after init()
                } else {
                    outcome = null; // locked (game decided on the board): stays silent
                    announced = true;
                }
                return;
            }
            // The side that was running keeps burning while the page was closed.
            if (isSide(s.turn) && typeof s.at === "number") {
                left[s.turn] = Math.max(
                    0,
                    left[s.turn] - Math.max(0, Date.now() - s.at),
                );
            }
        } catch (e) {
            /* corrupt entry: start fresh */
        }
    }

    /* ---------- markup ---------- */
    function build(side) {
        var el = d.createElement("div");
        el.className = "zgt zgt--" + side;
        el.setAttribute("role", "timer");
        el.setAttribute("data-zgt", side);
        el.setAttribute("data-running", "0");

        var seal = d.createElement("span");
        seal.className = "zgt-seal";
        seal.setAttribute("aria-hidden", "true");
        seal.textContent = SEALS[side];

        var time = d.createElement("span");
        time.className = "zgt-time";

        el.appendChild(seal);
        el.appendChild(time);
        return el;
    }

    /* Mounts the missing timers. Returns true when both seats have one. */
    function mount() {
        var complete = true;
        SIDES.forEach(function (side) {
            if (els[side] && els[side].isConnected) return;
            var seat = d.querySelector('.zg-seat[data-seat="' + side + '"]');
            if (!seat) {
                complete = false;
                return;
            }
            var old = seat.querySelector(":scope > .zgt");
            if (old) old.remove();
            var el = build(side);
            // Under the name, above the wooden command buttons.
            var actions = seat.querySelector(":scope > .zg-actions");
            if (actions) seat.insertBefore(el, actions);
            else seat.appendChild(el);
            els[side] = el;
            shown[side] = "";
        });
        paint();
        return complete;
    }

    /* ---------- drawing ---------- */
    function paint() {
        SIDES.forEach(function (side) {
            var el = els[side];
            if (!el) return;
            var ms = left[side];
            var text = format(ms);
            if (text !== shown[side]) {
                shown[side] = text;
                el.querySelector(".zgt-time").textContent = text;
                el.setAttribute("aria-label", text);
            }
            var running = !over && turn === side ? "1" : "0";
            if (el.getAttribute("data-running") !== running)
                el.setAttribute("data-running", running);

            var live = !over;
            el.classList.toggle("is-low", live && ms > 0 && ms <= 60000);
            el.classList.toggle("is-critical", live && ms > 0 && ms <= 10000);
            el.classList.toggle("is-flag", ms <= 0);

            // Final verdict on the plank: winner = still has time, loser = flagged.
            var verdict = "";
            if (over && outcome) {
                if (outcome === "draw") verdict = "draw";
                else verdict = outcome === side ? "win" : "lose";
            }
            if ((el.getAttribute("data-outcome") || "") !== verdict) {
                if (verdict) el.setAttribute("data-outcome", verdict);
                else el.removeAttribute("data-outcome");
            }
        });
    }

    /* ---------- clock loop ---------- */
    function tick() {
        if (over) return halt();
        settle();
        paint();
        if (turn && left[turn] <= 0) finish(false, false);
    }

    function run() {
        if (handle || over) return;
        mark = Date.now();
        handle = w.setInterval(tick, TICK_MS);
    }

    function halt() {
        if (handle) w.clearInterval(handle);
        handle = null;
    }

    /* Time is up: stop everything, decide, announce once. */
    function finish(external, restored, forced) {
        if (over && announced) return;
        settle();
        halt();
        turn = null;
        over = true;
        outcome = forced || decide();
        paint();
        save();
        announce(external, restored);
    }

    function announce(external, restored) {
        if (announced) return;
        announced = true;
        var winner = outcome === "draw" ? null : outcome;
        var loser = winner ? other(winner) : null;
        d.dispatchEvent(
            new CustomEvent("zigatimer:timeout", {
                detail: {
                    loser: loser,
                    winner: winner,
                    result: outcome,
                    remaining: secondsLeft(),
                    external: !!external,
                    restored: !!restored,
                },
            }),
        );
    }

    function bindOnce() {
        if (bound) return;
        bound = true;
        // A background tab throttles setInterval: re-account the moment it is visible again.
        d.addEventListener("visibilitychange", function () {
            if (!d.hidden && handle) tick();
        });
        w.addEventListener("focus", function () {
            if (handle) tick();
        });
        w.addEventListener("pagehide", function () {
            if (!over) settle();
            save();
        });
    }

    /* ---------- public api ---------- */
    var api = {
        init: function (opts) {
            opts = opts || {};
            halt();
            cfg.room = opts.room ? String(opts.room) : "";
            cfg.seconds = opts.seconds > 0 ? +opts.seconds : 900;
            cfg.increment = opts.increment > 0 ? +opts.increment : 0;
            left.red = left.black = cfg.seconds * 1000;
            turn = null;
            over = false;
            outcome = null;
            announced = false;
            mark = Date.now();
            restore();

            if (!mount()) {
                // Seats not parsed yet (script ran early): finish once the DOM is ready.
                d.addEventListener("DOMContentLoaded", mount, { once: true });
            }
            bindOnce();

            // Reloaded after time was already up (or while closed the clock ran out).
            if (over) {
                w.setTimeout(function () {
                    announce(false, true);
                }, 0);
            } else if (left.red <= 0 || left.black <= 0) {
                w.setTimeout(function () {
                    finish(false, true);
                }, 0);
            }
            return api;
        },

        setTurn: function (side, started) {
            if (over) return;
            mount(); // seats can be re-rendered; no-op when they are intact
            if (!isSide(side)) {
                settle();
                halt();
                turn = null;
                paint();
                save();
                return;
            }
            if (started === false) {
                // Nobody has moved yet: show the clocks, keep them frozen.
                settle();
                halt();
                turn = null;
                paint();
                return;
            }
            if (turn === side && handle) return;
            settle();
            // The side that just moved gets its increment.
            if (turn && turn !== side && cfg.increment)
                left[turn] += cfg.increment * 1000;
            turn = side;
            run();
            paint();
            save();
        },

        set: function (secs) {
            if (!secs || over) return;
            settle();
            SIDES.forEach(function (side) {
                if (typeof secs[side] === "number")
                    left[side] = Math.max(0, secs[side] * 1000);
            });
            mark = Date.now();
            paint();
            save();
            if (turn && left[turn] <= 0) finish(false, false);
        },

        end: function (result) {
            if (announced) return;
            var forced =
                result === "red" || result === "black" ? result : "draw";
            finish(true, false, forced);
        },

        lock: function () {
            if (over) return;
            settle();
            halt();
            turn = null;
            over = true;
            announced = true; // a decided game must not report a timeout afterwards
            outcome = null;
            paint();
            save();
        },

        get: function () {
            if (!over) settle();
            var s = secondsLeft();
            return {
                red: s.red,
                black: s.black,
                turn: turn,
                over: over,
                result: outcome,
            };
        },
    };

    w.ZigaTimer = api;
})(window, document);
