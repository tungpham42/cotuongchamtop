/* ==========================================================================
   Room · "waiting for the opponent" gate  (public/js/zg-start-gate.js)

   Markup : resources/views/layouts/partials/room/startGate.blade.php
   Styles : public/css/zg-start-gate.css

   room_master's syncStartGate() only toggles the `d-none` class on #zg-start-gate. Everything
   else lives here, so the game logic stays untouched:
     - draws the two generals with the piece set of the active theme (<html data-pieces-theme>)
       and redraws them when the theme is switched live;
     - flips data-state to "ready" when the gate is dismissed, so the CSS can show a short
       "opponent joined" beat before fading out;
     - counts how long the player has been waiting;
     - keeps the gate on the vertical centre of the board itself (#ban-co), not of the stage,
       which also holds the clock plaques and captured trays.
   Loaded with `defer`: the DOM is complete when this runs.
   ========================================================================== */
(function () {
    'use strict';

    var gate = document.getElementById('zg-start-gate');
    if (!gate) return;

    var root = document.documentElement;
    var base = (gate.getAttribute('data-piece-base') || '/img/xiangqipieces').replace(/\/+$/, '');
    var FALLBACK_SET = 'cozy';
    var pieces = gate.querySelectorAll('img[data-piece]');
    var clockEl = gate.querySelector('[data-gate-clock]');
    var since = Date.now();
    var ticker = null;

    function isShown() {
        return !gate.classList.contains('d-none');
    }

    /* ---------- pieces of the active theme ---------- */

    function piecesTheme() {
        var set = root.getAttribute('data-pieces-theme');
        if (set) return set;
        var board = root.getAttribute('data-board-theme') || '';
        var bundles = window.XQ_THEME_BUNDLES || {};
        return bundles[board] || board.replace(/^banco-/, '') || FALLBACK_SET;
    }

    function paintPieces() {
        var set = piecesTheme();
        Array.prototype.forEach.call(pieces, function (img) {
            var url = base + '/' + set + '/' + img.getAttribute('data-piece') + '.svg';
            if (img.getAttribute('src') === url) return;
            img.removeAttribute('data-failed');
            img.src = url;
        });
    }

    // An unknown set must not leave an empty hole: fall back to the default pieces once.
    Array.prototype.forEach.call(pieces, function (img) {
        img.addEventListener('error', function () {
            if (img.getAttribute('data-failed')) return;
            img.setAttribute('data-failed', '1');
            img.src = base + '/' + FALLBACK_SET + '/' + img.getAttribute('data-piece') + '.svg';
        });
    });

    /* ---------- waiting timer ---------- */

    function renderClock() {
        if (!clockEl) return;
        var s = Math.max(0, Math.floor((Date.now() - since) / 1000));
        var m = Math.floor(s / 60);
        s = s % 60;
        clockEl.textContent = m + ':' + (s < 10 ? '0' : '') + s;
    }

    function startClock() {
        if (ticker) return;
        since = Date.now();
        renderClock();
        ticker = setInterval(renderClock, 1000);
    }

    function stopClock() {
        if (!ticker) return;
        clearInterval(ticker);
        ticker = null;
    }

    /* ---------- shown <-> dismissed ---------- */

    function onToggle() {
        if (isShown()) {
            gate.setAttribute('data-state', 'waiting');
            paintPieces();
            startClock();
        } else {
            // The CSS keeps the gate on screen for a beat (transition delay on .d-none).
            gate.setAttribute('data-state', 'ready');
            stopClock();
        }
    }

    var wasShown = isShown();
    if (window.MutationObserver) {
        new MutationObserver(function () {
            var now = isShown();
            if (now === wasShown) return;
            wasShown = now;
            onToggle();
        }).observe(gate, { attributes: true, attributeFilter: ['class'] });

        // Theme switched while the gate is up: swap the generals for the new set.
        new MutationObserver(function () {
            if (isShown()) paintPieces();
        }).observe(root, { attributes: true, attributeFilter: ['data-pieces-theme', 'data-board-theme'] });
    }

    if (wasShown) {
        paintPieces();
        startClock();
    }

    /* ---------- centre on the board ---------- */

    function centerOnBoard() {
        var board = document.getElementById('ban-co');
        if (!board || !board.offsetHeight) return;
        gate.style.top = (board.offsetTop + board.offsetHeight / 2) + 'px';
    }

    centerOnBoard();
    window.addEventListener('resize', centerOnBoard);
    window.addEventListener('load', centerOnBoard);
    var boardEl = document.getElementById('ban-co');
    if (boardEl && window.ResizeObserver) new ResizeObserver(centerOnBoard).observe(boardEl);
})();
