<script>
    /**
     * XiangqiSound — Physically-inspired Web Audio sound engine.
     *
     * Everything is synthesized at runtime (no audio assets):
     *  - Wood: each impact is rendered sample by sample (contact crack + damped
     *    board and piece resonances + soft clipping), with per-hit
     *    randomization so no two moves sound identical.
     *  - Bell / gong: inharmonic modal synthesis with slow "bloom" partials.
     *  - Taiko: pitch-dropping membrane + stick attack.
     *  - Guzheng-style pluck: filtered, bright-to-dark string voice (D major pentatonic).
     *  - Shared master bus: compressor + generated wooden-room reverb, plus a
     *    short, tight room for the wood impacts.
     */
    (function () {
        'use strict';

        // ---------------------------------------------------------------------
        // Core state
        // ---------------------------------------------------------------------
        const MASTER_GAIN = 0.9;

        let ctx = null;
        let bus = null;        // { master, dry, send, room }
        let noiseBuf = null;
        let volume = 1;

        const rnd = (a, b) => a + Math.random() * (b - a);
        const jit = (v, pct) => v * (1 + rnd(-pct, pct));

        // D major pentatonic — warm, "Chinese instrument" colour.
        const N = {
            D2: 73.42, A2: 110.0, D3: 146.83, A3: 220.0, D4: 293.66,
            E4: 329.63, Fs4: 369.99, A4: 440.0, B4: 493.88,
            D5: 587.33, E5: 659.25, Fs5: 739.99, A5: 880.0, B5: 987.77,
            D6: 1174.66, E6: 1318.51, Fs6: 1479.98, D7: 2349.32
        };

        // ---------------------------------------------------------------------
        // Context + master bus
        // ---------------------------------------------------------------------
        function makeImpulse(c, seconds, power) {
            const len = Math.floor(c.sampleRate * seconds);
            const buf = c.createBuffer(2, len, c.sampleRate);
            for (let ch = 0; ch < 2; ch++) {
                const d = buf.getChannelData(ch);
                let lp = 0;
                for (let i = 0; i < len; i++) {
                    lp += ((Math.random() * 2 - 1) - lp) * 0.35; // darker, wood-room tone
                    d[i] = lp * Math.pow(1 - i / len, power);
                }
            }
            return buf;
        }

        function buildBus(c) {
            const master = c.createGain();
            master.gain.value = MASTER_GAIN * volume;

            const comp = c.createDynamicsCompressor();
            comp.threshold.value = -14;
            comp.knee.value = 12;
            comp.ratio.value = 4;
            comp.attack.value = 0.003;
            comp.release.value = 0.2;

            const dry = c.createGain();
            const send = c.createGain();
            const conv = c.createConvolver();
            conv.buffer = makeImpulse(c, 1.8, 3.2);
            const wetOut = c.createGain();
            wetOut.gain.value = 0.8;

            dry.connect(master);
            send.connect(conv);
            conv.connect(wetOut);
            wetOut.connect(master);
            master.connect(comp);
            comp.connect(c.destination);

            // Short room for wood hits: a long tail would blur the "crack"
            const room = c.createConvolver();
            room.buffer = makeImpulse(c, 0.28, 4);
            room.connect(master);

            bus = { master, dry, send, room };

            // 2s of white noise, reused by every noise voice
            noiseBuf = c.createBuffer(1, c.sampleRate * 2, c.sampleRate);
            const nd = noiseBuf.getChannelData(0);
            for (let i = 0; i < nd.length; i++) nd[i] = Math.random() * 2 - 1;
        }

        function getContext() {
            if (!ctx) {
                const Ctor = window.AudioContext || window.webkitAudioContext;
                if (!Ctor) return null;
                try {
                    ctx = new Ctor({ latencyHint: 'interactive' });
                } catch (e) {
                    ctx = new Ctor();
                }
                buildBus(ctx);
            }
            if (ctx.state === 'suspended') ctx.resume();
            return ctx;
        }

        function isMuted() {
            const el = document.getElementById('nuoc-co');
            return !!(el && el.muted);
        }

        // Browsers block audio until a gesture: unlock on the first interaction
        // so the very first move is never silent.
        (function armUnlock() {
            const events = ['pointerdown', 'keydown', 'touchstart'];
            const unlock = function () {
                getContext();
                events.forEach(function (e) { window.removeEventListener(e, unlock, true); });
            };
            events.forEach(function (e) {
                window.addEventListener(e, unlock, { capture: true, passive: true });
            });
        })();

        // ---------------------------------------------------------------------
        // Routing + envelopes
        // ---------------------------------------------------------------------
        function route(node, o) {
            let last = node;
            if (o.pan && ctx.createStereoPanner) {
                const p = ctx.createStereoPanner();
                p.pan.value = Math.max(-1, Math.min(1, o.pan));
                node.connect(p);
                last = p;
            }
            last.connect(bus.dry);
            if (o.wet > 0) {
                const s = ctx.createGain();
                s.gain.value = o.wet;
                last.connect(s);
                s.connect(o.tight ? bus.room : bus.send);
            }
        }

        function adsr(param, t, peak, attack, decay) {
            param.setValueAtTime(0.0001, t);
            param.linearRampToValueAtTime(peak, t + attack);
            param.exponentialRampToValueAtTime(0.0001, t + attack + decay);
        }

        // ---------------------------------------------------------------------
        // Primitive voices
        // ---------------------------------------------------------------------
        /** Oscillator voice with optional pitch glide and filter sweep. */
        function voice(t, o) {
            const attack = o.attack !== undefined ? o.attack : 0.002;
            const decay = o.decay !== undefined ? o.decay : 0.2;

            const osc = ctx.createOscillator();
            osc.type = o.type || 'sine';
            osc.frequency.setValueAtTime(o.freq, t);
            if (o.freqEnd) {
                osc.frequency.exponentialRampToValueAtTime(Math.max(o.freqEnd, 1), t + (o.glide || decay));
            }
            if (o.detune) osc.detune.value = o.detune;

            const g = ctx.createGain();
            adsr(g.gain, t, o.gain !== undefined ? o.gain : 0.2, attack, decay);

            let head = osc;
            if (o.filter) {
                const f = ctx.createBiquadFilter();
                f.type = o.filter.type || 'lowpass';
                f.Q.value = o.filter.q || 0.7;
                f.frequency.setValueAtTime(o.filter.freq, t);
                if (o.filter.freqEnd) {
                    f.frequency.exponentialRampToValueAtTime(o.filter.freqEnd, t + (o.filter.time || decay));
                }
                head.connect(f);
                head = f;
            }
            head.connect(g);
            route(g, o);

            osc.start(t);
            osc.stop(t + attack + decay + 0.05);
            osc.onended = function () {
                try { osc.disconnect(); g.disconnect(); } catch (e) { /* already gone */ }
            };
        }

        /** Filtered noise voice for clicks, scrapes, whooshes and cymbal swells. */
        function noise(t, o) {
            const attack = o.attack !== undefined ? o.attack : 0.001;
            const decay = o.decay !== undefined ? o.decay : 0.05;

            const src = ctx.createBufferSource();
            src.buffer = noiseBuf;
            src.loop = true;

            const f = ctx.createBiquadFilter();
            f.type = o.type || 'bandpass';
            f.Q.value = o.q || 1;
            f.frequency.setValueAtTime(o.freq || 2000, t);
            if (o.freqEnd) f.frequency.exponentialRampToValueAtTime(o.freqEnd, t + attack + decay);

            const g = ctx.createGain();
            adsr(g.gain, t, o.gain !== undefined ? o.gain : 0.2, attack, decay);

            src.connect(f);
            f.connect(g);
            route(g, o);

            src.start(t, rnd(0, 1.9));
            src.stop(t + attack + decay + 0.05);
            src.onended = function () {
                try { src.disconnect(); f.disconnect(); g.disconnect(); } catch (e) { /* already gone */ }
            };
        }

        // ---------------------------------------------------------------------
        // Instruments
        // ---------------------------------------------------------------------

        // Resonances of a thick wooden disc hitting a wooden board.
        // [frequency Hz, amplitude, decay time constant in seconds, is board]
        const WOOD_MODES = [
            [118, 0.55, 0.030, true],
            [192, 0.90, 0.026, true],
            [355, 0.70, 0.019, true],
            [610, 0.55, 0.013, true],
            [1040, 0.80, 0.0085, false],
            [1720, 0.70, 0.0065, false],
            [2650, 0.50, 0.0045, false],
            [3900, 0.30, 0.0028, false]
        ];

        /**
         * Render one impact into a mono buffer. Doing this per sample gives an
         * instant attack and lets the hit be clipped like a real hard slam,
         * which separate oscillators cannot do.
         */
        function renderImpact(pitch, vel, bright, size) {
            const sr = ctx.sampleRate;
            const len = Math.floor(sr * (0.06 + 0.14 * size));
            const buf = ctx.createBuffer(1, len, sr);
            const d = buf.getChannelData(0);

            // `pitch` keeps its old meaning (210 = normal piece). The piece's
            // resonances follow it closely; the big board barely moves.
            const ratio = pitch / 210;

            WOOD_MODES.forEach(function (m) {
                const isBoard = m[3];
                const f = m[0] * Math.pow(ratio, isBoard ? 0.25 : 0.55) * jit(1, 0.045);
                const amp = m[1] * jit(1, 0.25) * (isBoard ? vel : bright);
                const tau = m[2] * size * jit(1, 0.15);
                const step = 2 * Math.PI * f / sr;
                const fall = Math.exp(-1 / (tau * sr));
                const phase = rnd(-0.3, 0.3);
                let env = amp;
                for (let i = 0; i < len; i++) {
                    d[i] += env * Math.sin(step * i + phase);
                    env *= fall;
                }
            });

            // Contact noise: a very short bright "crack" over a duller "slap"
            const crackFall = Math.exp(-1 / (0.0011 * sr));
            const slapFall = Math.exp(-1 / (0.007 * size * sr));
            const slapCoef = 1 - Math.exp(-2 * Math.PI * 2600 * bright / sr);
            let crack = 2.4 * bright * vel;
            let slap = 1.5;
            let prev = 0;
            let low = 0;
            for (let i = 0; i < len; i++) {
                const n = Math.random() * 2 - 1;
                low += (n - low) * slapCoef;
                d[i] += (n - prev) * 0.5 * crack + low * slap;
                prev = n;
                crack *= crackFall;
                slap *= slapFall;
            }

            // Soft clip (harder hits drive harder), normalise, fade the tail out
            const drive = 0.5 + 0.9 * vel;
            let peak = 0;
            for (let i = 0; i < len; i++) {
                d[i] = Math.tanh(d[i] * drive * 0.55);
                peak = Math.max(peak, Math.abs(d[i]));
            }
            const fade = Math.floor(sr * 0.008);
            for (let i = 0; i < len; i++) {
                d[i] *= Math.min(1, (len - i) / fade) / (peak || 1);
            }
            return buf;
        }

        /**
         * Wooden piece striking a wooden board.
         * @param {number} t     start time
         * @param {object} o     pitch (Hz), vel (0-1), bright, size (ring length), pan, wet
         */
        function woodHit(t, o) {
            const pitch = jit(o.pitch || 210, 0.05);
            const vel = o.vel !== undefined ? o.vel : 0.8;
            const bright = o.bright || 1;
            const size = o.size || 1;

            const src = ctx.createBufferSource();
            src.buffer = renderImpact(pitch, vel, bright, size);

            const g = ctx.createGain();
            g.gain.value = 0.95 * vel;

            src.connect(g);
            route(g, { pan: o.pan || 0, wet: o.wet !== undefined ? o.wet : 0.22, tight: true });

            src.start(t);
            src.onended = function () {
                try { src.disconnect(); g.disconnect(); } catch (e) { /* already gone */ }
            };
        }

        /** Inharmonic bell: bright strike that rings and fades. */
        function bell(t, freq, o) {
            o = o || {};
            const gain = o.gain !== undefined ? o.gain : 0.2;
            const decay = o.decay || 1.6;
            const pan = o.pan || 0;
            const wet = o.wet !== undefined ? o.wet : 0.35;

            // [ratio, amplitude, decay multiplier]
            const partials = [[1, 1, 1], [2, 0.6, 0.7], [2.76, 0.45, 0.5], [4.07, 0.25, 0.35], [5.4, 0.18, 0.25], [6.8, 0.1, 0.15]];
            partials.forEach(function (p, i) {
                voice(t, {
                    freq: freq * p[0], gain: gain * p[1], decay: decay * p[2],
                    attack: 0.001, pan: pan, wet: wet, detune: i ? rnd(-4, 4) : 0
                });
            });
            noise(t, { type: 'bandpass', freq: freq * 4, q: 2, gain: gain * 0.5, decay: 0.02, pan: pan, wet: wet });
        }

        /** Tam-tam style gong: beating partials that bloom after the strike. */
        function gong(t, base, o) {
            o = o || {};
            const gain = o.gain !== undefined ? o.gain : 0.3;
            const decay = o.decay || 3.5;
            const wet = o.wet !== undefined ? o.wet : 0.5;
            const pan = o.pan || 0;

            const partials = [[1, 1, 1], [1.19, 0.7, 0.9], [1.52, 0.6, 0.8], [2.04, 0.5, 0.7], [2.76, 0.4, 0.55], [3.53, 0.3, 0.4], [4.7, 0.2, 0.3]];
            partials.forEach(function (p, i) {
                const f = base * p[0];
                voice(t, {
                    freq: f * 1.004, freqEnd: f * (i === 0 ? 0.985 : 1),
                    glide: decay * 0.6,
                    gain: gain * p[1], decay: decay * p[2],
                    attack: 0.01 + i * 0.03,               // upper partials bloom in
                    detune: rnd(-6, 6), pan: pan, wet: wet
                });
            });
            noise(t, { type: 'lowpass', freq: 900, q: 0.7, gain: gain * 0.9, decay: 0.12, pan: pan, wet: wet });
            // Shimmering metallic wash
            noise(t, { type: 'highpass', freq: 3500, q: 0.5, gain: gain * 0.2, attack: 0.25, decay: decay * 0.45, pan: pan, wet: wet });
        }

        /** Taiko drum: stick attack, membrane thump with pitch drop, body noise. */
        function taiko(t, o) {
            o = o || {};
            const gain = o.gain !== undefined ? o.gain : 0.8;
            const pitch = o.pitch || 95;
            const wet = o.wet !== undefined ? o.wet : 0.3;
            const pan = o.pan || 0;

            voice(t, { freq: pitch * 2.2, freqEnd: pitch * 0.55, glide: 0.12, gain: gain * 0.9, decay: 0.38, pan: pan, wet: wet });
            voice(t, { type: 'triangle', freq: pitch * 3.3, freqEnd: pitch * 1.2, glide: 0.05, gain: gain * 0.25, decay: 0.12, pan: pan, wet: wet });
            noise(t, { type: 'bandpass', freq: 350, q: 0.7, gain: gain * 0.5, decay: 0.1, pan: pan, wet: wet });
            noise(t, { type: 'highpass', freq: 3000, gain: gain * 0.25, decay: 0.012, pan: pan, wet: 0 });
        }

        /** Guzheng-style plucked string: bright attack settling into a warm tone. */
        function pluck(t, freq, o) {
            o = o || {};
            const gain = o.gain !== undefined ? o.gain : 0.18;
            const decay = o.decay || 1.1;
            const bright = o.bright || 1;
            const pan = o.pan || 0;
            const wet = o.wet !== undefined ? o.wet : 0.3;
            const filter = { type: 'lowpass', freq: Math.min(freq * 7 * bright, 12000), freqEnd: freq * 1.8, time: 0.35, q: 1.2 };

            voice(t, { type: 'triangle', freq: freq * 1.015, freqEnd: freq, glide: 0.04, gain: gain, decay: decay, filter: filter, pan: pan, wet: wet });
            voice(t, { type: 'sawtooth', freq: freq * 1.015, freqEnd: freq, glide: 0.04, gain: gain * 0.35, decay: decay * 0.8, detune: 5, filter: filter, pan: pan, wet: wet });
            voice(t, { type: 'sine', freq: freq * 2, gain: gain * 0.25, decay: decay * 0.6, pan: pan, wet: wet });
            noise(t, { type: 'bandpass', freq: Math.min(freq * 5, 9000), q: 1.5, gain: gain * 0.3, decay: 0.008, pan: pan, wet: 0 });
        }

        // ---------------------------------------------------------------------
        // Scheduler wrapper
        // ---------------------------------------------------------------------
        function play(fn) {
            if (isMuted()) return;
            const c = getContext();
            if (!c) return;
            try {
                fn(c.currentTime + 0.005);
            } catch (e) {
                if (window.console) console.warn('XiangqiSound error:', e);
            }
        }

        // ---------------------------------------------------------------------
        // Public sound cues
        // ---------------------------------------------------------------------
        const XiangqiSound = {
            /** Standard move: piece slapped down, with a tiny rebound. */
            playMove() {
                play(function (t) {
                    const pan = rnd(-0.12, 0.12);
                    woodHit(t, { pitch: rnd(195, 230), vel: rnd(0.85, 1), size: 1.05, pan: pan });
                    woodHit(t + rnd(0.026, 0.034), { pitch: rnd(330, 390), vel: 0.18, size: 0.45, pan: pan });
                });
            },

            /** Capture: piece cracks onto piece, slams into the board, the loser clatters off. */
            playCapture() {
                play(function (t) {
                    woodHit(t, { pitch: rnd(330, 370), vel: 0.8, bright: 1.45, size: 0.7 });
                    woodHit(t + 0.016, { pitch: rnd(150, 170), vel: 1, bright: 1.25, size: 1.5 });
                    noise(t + 0.03, { type: 'bandpass', freq: 2200, freqEnd: 900, q: 1.1, gain: 0.09, decay: 0.07, wet: 0.1 });
                    let dt = 0.085;
                    for (let i = 0; i < 4; i++) {
                        woodHit(t + dt, { pitch: rnd(360, 500), vel: 0.45 / (i + 1), size: 0.55, pan: rnd(-0.3, 0.3) });
                        dt += rnd(0.045, 0.065) * (1 - i * 0.18);
                    }
                });
            },

            /** Soft tick when a piece is picked up / selected. */
            playSelect() {
                play(function (t) {
                    woodHit(t, { pitch: 430, vel: 0.25, size: 0.5, bright: 1.4 });
                });
            },

            /** Dull double knock for an illegal move. */
            playIllegal() {
                play(function (t) {
                    woodHit(t, { pitch: 150, vel: 0.6, bright: 0.6, size: 0.8 });
                    woodHit(t + 0.1, { pitch: 140, vel: 0.55, bright: 0.6, size: 0.8 });
                });
            },

            /** Clock tick for low-time warnings. */
            playTick() {
                play(function (t) {
                    woodHit(t, { pitch: 620, vel: 0.3, size: 0.4, bright: 1.3 });
                });
            },

            /** Game start: soft gong, pieces set, then a rising guzheng flourish. */
            playOpening() {
                play(function (t) {
                    gong(t, N.D3, { gain: 0.12, decay: 2.2, wet: 0.5 });
                    woodHit(t, { pitch: 205, vel: 0.6 });
                    woodHit(t + 0.09, { pitch: 245, vel: 0.5 });

                    [N.D5, N.Fs5, N.A5, N.D6].forEach(function (f, i) {
                        pluck(t + 0.1 + i * 0.075, f, { gain: 0.15, pan: -0.35 + i * 0.23, decay: 0.9 });
                    });
                    const chord = t + 0.46;
                    [N.D5, N.A5, N.D6, N.Fs6].forEach(function (f, i) {
                        pluck(chord, f, { gain: 0.13, pan: -0.2 + i * 0.13, decay: 1.5 });
                    });
                    bell(chord, N.D6, { gain: 0.08, decay: 1.4 });
                });
            },

            /** Check: wooden alert knock plus a rising double bell. */
            playCheck() {
                play(function (t) {
                    woodHit(t, { pitch: 520, vel: 0.7, bright: 1.3, size: 0.7 });
                    voice(t, { freq: 98, freqEnd: 70, glide: 0.2, gain: 0.25, decay: 0.25, wet: 0.2 });
                    bell(t, N.B5, { gain: 0.2, decay: 1.5, pan: -0.15 });
                    bell(t + 0.16, N.E6, { gain: 0.24, decay: 1.8, pan: 0.15 });
                });
            },

            /** Victory: double taiko, big gong, cymbal wash, pentatonic run, sparkle. */
            playWin() {
                play(function (t) {
                    taiko(t, { gain: 0.8, pitch: 95 });
                    taiko(t + 0.17, { gain: 1, pitch: 85 });
                    gong(t + 0.17, N.D2, { gain: 0.42, decay: 4.2, wet: 0.55 });

                    [N.D5, N.E5, N.Fs5, N.A5, N.B5, N.D6, N.Fs6].forEach(function (f, i) {
                        pluck(t + 0.55 + i * 0.06, f, { gain: 0.17, pan: -0.5 + i * 0.16, decay: 1.0 });
                    });

                    const fin = t + 1.05;
                    taiko(fin, { gain: 0.6, pitch: 110 });
                    [N.D5, N.A5, N.D6, N.Fs6].forEach(function (f, i) {
                        pluck(fin, f, { gain: 0.15, pan: -0.25 + i * 0.17, decay: 2.2, wet: 0.4 });
                    });
                    bell(fin, N.D7, { gain: 0.1, decay: 2.2, wet: 0.5 });

                    const sparkle = [N.A5, N.D6, N.E6, N.Fs6, N.D7];
                    for (let i = 0; i < 6; i++) {
                        bell(fin + 0.08 + i * rnd(0.07, 0.11), sparkle[Math.floor(rnd(0, sparkle.length))],
                            { gain: 0.04, decay: 0.9, pan: rnd(-0.6, 0.6), wet: 0.5 });
                    }
                });
            },

            /** Defeat: heavy single drum, low gong, falling plucks that settle low. */
            playLose() {
                play(function (t) {
                    taiko(t, { gain: 0.7, pitch: 70 });
                    gong(t + 0.05, 55, { gain: 0.4, decay: 4, wet: 0.55 });

                    [N.A5, N.Fs5, N.E5, N.D5].forEach(function (f, i) {
                        pluck(t + 0.45 + i * 0.2, f, { gain: 0.14, bright: 0.6, decay: 1.4, pan: 0.3 - i * 0.2 });
                    });
                    pluck(t + 1.35, N.D4, { gain: 0.2, bright: 0.5, decay: 2.2, wet: 0.4 });
                    pluck(t + 1.35, N.A3, { gain: 0.12, bright: 0.5, decay: 2.2, wet: 0.4 });
                });
            },

            /**
             * Checkmate. Pass 'win' or 'lose' for a personalised finale;
             * with no argument it plays a neutral gong, drum and resolve.
             */
            playCheckmate(result) {
                if (result === 'win') return this.playWin();
                if (result === 'lose' || result === 'loss') return this.playLose();
                play(function (t) {
                    taiko(t, { gain: 0.8, pitch: 90 });
                    gong(t, N.D2, { gain: 0.38, decay: 3.6, wet: 0.55 });
                    pluck(t + 0.5, N.D5, { gain: 0.13, decay: 1.6, wet: 0.4 });
                    pluck(t + 0.56, N.A5, { gain: 0.11, decay: 1.8, wet: 0.4 });
                });
            },

            /** Stalemate / draw: hollow knocks and a suspended note that resolves. */
            playStalemate() {
                play(function (t) {
                    woodHit(t, { pitch: 230, vel: 0.5, bright: 0.8 });
                    woodHit(t + 0.1, { pitch: 215, vel: 0.4, bright: 0.8 });
                    pluck(t + 0.1, N.E5, { gain: 0.13, bright: 0.7, decay: 1.2, wet: 0.45 });
                    pluck(t + 0.45, N.D5, { gain: 0.14, bright: 0.7, decay: 1.8, wet: 0.45 });
                    pluck(t + 0.45, N.A4, { gain: 0.09, bright: 0.7, decay: 1.8, wet: 0.45 });
                    bell(t + 0.45, N.A5, { gain: 0.05, decay: 1.8, wet: 0.5 });
                });
            },

            /**
             * Generic game-over dispatcher for older call sites.
             * @param {'win'|'lose'|'loss'|'checkmate'|'stalemate'|'draw'|string|undefined} reason
             */
            playGameOver(reason) {
                if (reason === 'stalemate' || reason === 'draw') return this.playStalemate();
                if (reason === 'win') return this.playWin();
                if (reason === 'lose' || reason === 'loss') return this.playLose();
                return this.playCheckmate();
            },

            /** Master volume, 0 to 1.5 (1 = default). */
            setVolume(v) {
                volume = Math.max(0, Math.min(1.5, Number(v) || 0));
                if (bus) bus.master.gain.value = MASTER_GAIN * volume;
            }
        };

        window.XiangqiSound = XiangqiSound;

        // --- Backward-compatible shims -------------------------------------------------
        // Existing blade templates still call these old audio-element style hooks.
        window.nuocCo = { play: function () { XiangqiSound.playMove(); } };
        window.hetTran = { play: function () { XiangqiSound.playGameOver(); } };
        window.playMoveSound = function () { XiangqiSound.playMove(); };
    })();
</script>
