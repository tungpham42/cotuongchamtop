/*!
 * coup-online.js — browser side of online Cờ úp rooms (see CoupRoomController).
 *
 * The server is authoritative and never sends what a face-down piece really is, so this file
 * only (1) polls the public state, (2) sends moves/resignations, (3) hands each new state to
 * the page, which loads it into the normal CoUp engine for rendering and move highlighting.
 */
(function (global) {
    'use strict';

    function CoUpOnline(opts) {
        this.code = opts.code;
        this.base = opts.base || '/api/coup';
        this.csrf = opts.csrf || '';
        this.onState = opts.onState || function () {};
        this.onClock = opts.onClock || function () {};
        this.onError = opts.onError || function () {};
        this.etag = null;
        this.gameVersion = -1;
        this.timer = null;
        this.running = false;
        this.inflight = false;
    }

    CoUpOnline.request = function (method, url, body, csrf) {
        var init = {
            method: method,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        };
        if (method !== 'GET') {
            init.headers['Content-Type'] = 'application/json';
            init.headers['X-CSRF-TOKEN'] = csrf || '';
            init.body = JSON.stringify(body || {});
        }
        return fetch(url, init).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) {
                    var err = new Error(data.message || ('HTTP ' + res.status));
                    err.status = res.status;
                    err.data = data;
                    throw err;
                }
                return data;
            });
        });
    };

    /** Creates a room (the caller becomes host/Red). Resolves {code}. */
    CoUpOnline.createRoom = function (name, csrf, base) {
        return CoUpOnline.request('POST', (base || '/api/coup') + '/rooms', { name: name }, csrf);
    };

    var P = CoUpOnline.prototype;

    P.url = function (path) {
        return this.base + '/rooms/' + encodeURIComponent(this.code) + path;
    };

    // Accepts a full payload unless it is older than what we already show.
    P.accept = function (p) {
        if (!p || p.changed === false) {
            if (p && p.clock) this.onClock(p.clock);
            return false;
        }
        if (p.version < this.gameVersion) return false;      // a poll that raced a move
        if (p.etag === this.etag) { if (p.clock) this.onClock(p.clock); return false; }
        this.etag = p.etag;
        this.gameVersion = p.version;
        this.onState(p);
        return true;
    };

    P.fetchState = function () {
        var self = this;
        if (self.inflight) return Promise.resolve();
        self.inflight = true;
        var q = self.etag ? '?since=' + encodeURIComponent(self.etag) : '';
        return CoUpOnline.request('GET', self.url('/state' + q))
            .then(function (p) { self.accept(p); })
            .catch(function (e) { self.onError(e, 'state'); })
            .then(function () { self.inflight = false; });
    };

    P.start = function () {
        var self = this;
        if (self.running) return;
        self.running = true;
        (function loop() {
            if (!self.running) return;
            self.fetchState().then(function () {
                if (!self.running) return;
                self.timer = setTimeout(loop, document.hidden ? 5000 : 1500);
            });
        })();
    };

    P.stop = function () { this.running = false; clearTimeout(this.timer); };

    /** Re-poll right now (tab became visible again, or after an error). */
    P.poke = function () { clearTimeout(this.timer); this.etag = null; this.fetchState(); };

    P.move = function (from, to) {
        var self = this;
        return CoUpOnline.request('POST', self.url('/move'), { from: from, to: to, version: self.gameVersion }, self.csrf)
            .then(function (p) { self.accept(p); return p; });
    };

    P.resign = function () {
        var self = this;
        return CoUpOnline.request('POST', self.url('/resign'), {}, self.csrf)
            .then(function (p) { self.accept(p); return p; });
    };

    global.CoUpOnline = CoUpOnline;
})(window);
