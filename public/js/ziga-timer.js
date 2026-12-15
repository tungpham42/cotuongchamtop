/* ==========================================================================
   Ziga-style seat timer  (public/js/ziga-timer.js)  ·  v3, server clock

   The clock lives in MySQL (table room_timers) and is served by
   GET /api/room/{code}/timer (TimerController). This file only DISPLAYS it:
   every browser, device and reload shows the same values. Nothing is kept in
   localStorage and no time value is ever sent to the server.

   Between two answers from the server the running clock is counted down with
   performance.now(), so the device's wall clock does not matter.

   API
     ZigaTimer.init({ url: '/api/room/ABC123/timer', seconds: 900 })
         mounts a timer in every  .zg-seat[data-seat="red|black"]  and starts
         polling. `seconds` is only shown until the first answer arrives.
     ZigaTimer.refresh()       ask the server now (after a move, a broadcast...)
     ZigaTimer.hold(true)      stop counting locally (the board shows the game is
                               over); the server's values are still applied.
     ZigaTimer.get()  ->  { red, black, turn, over, result }   (seconds)

   EVENT  document 'zigatimer:timeout'  (once, when the SERVER says time is up)
     detail: {
       loser, winner, result:  'red' | 'black',
       remaining: { red, black },   seconds
       restored: boolean            true when the page was opened after time up
     }
   ========================================================================== */
(function (w, d) {
    "use strict";

    var SIDES = ["red", "black"];
    var SEALS = { red: "帥", black: "將" };
    var TICK_MS = 200;
    var POLL_MS = 5000;
    var TIMEOUT_MS = 8000;

    var url = "";
    var left = { red: 0, black: 0 }; // milliseconds left, as of `anchor`
    var anchor = 0; // performance.now() matching `left`
    var turn = null; // side whose clock is running, or null
    var over = false;
    var outcome = null; // 'red' | 'black' when time ran out
    var held = false;
    var rev = -1; // newest server revision applied
    var announced = false;
    var loaded = false; // at least one answer received
    var busy = false;
    var again = false; // refresh() was called while a request was in flight
    var askedAt = 0;
    var ticker = null;
    var poller = null;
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

    function remaining(side) {
        if (turn !== side || over || held) return left[side];
        return Math.max(0, left[side] - Math.max(0, performance.now() - anchor));
    }

    function secondsLeft() {
        return {
            red: Math.ceil(remaining("red") / 1000),
            black: Math.ceil(remaining("black") / 1000),
        };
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
            var ms = remaining(side);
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

    /* ---------- server ---------- */
    function apply(s, at) {
        if (!s || typeof s.red_ms !== "number" || s.rev < rev) return;
        var first = !loaded;
        loaded = true;
        rev = s.rev;
        left.red = s.red_ms;
        left.black = s.black_ms;
        anchor = at;
        turn = s.turn;
        over = !!s.over;
        outcome = s.result;
        paint();

        if (over) stop();
        if (over && outcome && !announced) {
            announced = true;
            d.dispatchEvent(
                new CustomEvent("zigatimer:timeout", {
                    detail: {
                        loser: outcome === "red" ? "black" : "red",
                        winner: outcome,
                        result: outcome,
                        remaining: secondsLeft(),
                        restored: first,
                    },
                }),
            );
        }
    }

    function refresh() {
        if (!url) return;
        if (busy) {
            again = true;
            return;
        }
        busy = true;
        var sent = performance.now();
        askedAt = sent;
        var abort = w.AbortController ? new AbortController() : null;
        var limit = w.setTimeout(function () {
            if (abort) abort.abort();
        }, TIMEOUT_MS);

        w.fetch(url, {
            cache: "no-store",
            headers: { Accept: "application/json" },
            signal: abort ? abort.signal : undefined,
        })
            .then(function (res) {
                if (!res.ok) throw new Error(res.status);
                return res.json();
            })
            .then(function (state) {
                // The server read its clock about half way through the round trip.
                apply(state, (sent + performance.now()) / 2);
            })
            .catch(function () {
                /* offline or server error: keep counting, the next poll corrects it */
            })
            .then(function () {
                w.clearTimeout(limit);
                busy = false;
                if (again) {
                    again = false;
                    refresh();
                }
            });
    }

    function tick() {
        paint();
        // Only the server may call time: ask it as soon as the display reaches 0.
        if (turn && !over && !held && remaining(turn) <= 0 && performance.now() - askedAt > 1000)
            refresh();
    }

    function stop() {
        if (ticker) w.clearInterval(ticker);
        if (poller) w.clearInterval(poller);
        ticker = poller = null;
    }

    function bindOnce() {
        if (bound) return;
        bound = true;
        // Background tabs and sleeping phones: re-read the server as soon as we are back.
        d.addEventListener("visibilitychange", function () {
            if (!d.hidden) refresh();
        });
        ["focus", "online", "pageshow"].forEach(function (name) {
            w.addEventListener(name, refresh);
        });
    }

    /* ---------- public api ---------- */
    var api = {
        init: function (opts) {
            opts = opts || {};
            stop();
            url = opts.url || "";
            left.red = left.black = (opts.seconds > 0 ? +opts.seconds : 900) * 1000;
            turn = null;
            over = held = announced = loaded = false;
            outcome = null;
            rev = -1;

            if (!mount()) {
                // Seats not parsed yet (script ran early): finish once the DOM is ready.
                d.addEventListener("DOMContentLoaded", mount, { once: true });
            }
            bindOnce();
            ticker = w.setInterval(tick, TICK_MS);
            poller = w.setInterval(refresh, POLL_MS);
            refresh();
            return api;
        },

        refresh: refresh,

        hold: function (on) {
            on = !!on;
            if (on === held) return;
            SIDES.forEach(function (side) {
                left[side] = remaining(side);
            });
            anchor = performance.now();
            held = on;
            paint();
        },

        get: function () {
            var s = secondsLeft();
            return { red: s.red, black: s.black, turn: turn, over: over, result: outcome };
        },
    };

    w.ZigaTimer = api;
})(window, document);
