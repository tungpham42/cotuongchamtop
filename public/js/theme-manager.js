/**
 * Xiangqi theme manager
 *
 * Single source of truth: <html data-board-theme="banco-cozy">
 *   board SVG  -> {base}/img/xiangqiboards/banco-cozy.svg
 *   pieces     -> {base}/img/xiangqipieces/cozy/{piece}.svg
 *
 * Both attributes are set before first paint by common/themeBoot.blade.php.
 *
 * Pieces follow the board: the pairing comes from window.XQ_THEME_BUNDLES =
 * { 'banco-cozy': 'cozy', ... } (and the .theme-bundle buttons in themeSelector)
 * and falls back to stripping the "banco-" prefix.
 *
 * Changing the attribute (XQTheme.set(), updateBoardTheme(), or by hand) re-renders
 * every board on the page. Load this file BEFORE the Xiangqiboard library.
 */

/* ------------------------------------------------------------------ *
 * 1. Constructor tracking (unchanged): lets us reach the live game
 *    board(s) created by page scripts.
 * ------------------------------------------------------------------ */
(function setupXiangqiBoardTracking() {
  if (window.__XIANGQI_TRACKER_READY__) {
    return;
  }

  window.__XIANGQI_TRACKER_READY__ = true;

  const registerInstance = instance => {
    if (!instance || typeof instance !== 'object') {
      return;
    }

    if (instance.__themeTrackerRegistered) {
      return;
    }

    instance.__themeTrackerRegistered = true;
    const store = window.__XIANGQI_BOARD_INSTANCES__ = window.__XIANGQI_BOARD_INSTANCES__ || [];
    store.push(instance);
  };

  const wrapConstructor = ctor => {
    if (typeof ctor !== 'function') {
      return ctor;
    }

    if (ctor.__themeTrackerPatched) {
      return ctor;
    }

    const wrapped = function () {
      const instance = ctor.apply(this, arguments);
      registerInstance(instance);
      return instance;
    };

    try {
      Object.keys(ctor).forEach(key => {
        wrapped[key] = ctor[key];
      });
    } catch (error) {
      console.debug('Board tracker static copy error:', error);
    }

    if (ctor.prototype) {
      wrapped.prototype = ctor.prototype;
    }

    wrapped.__originalConstructor = ctor;
    wrapped.__themeTrackerPatched = true;
    return wrapped;
  };

  try {
    const descriptor = Object.getOwnPropertyDescriptor(window, 'Xiangqiboard');

    if (!descriptor || descriptor.configurable) {
      Object.defineProperty(window, 'Xiangqiboard', {
        configurable: true,
        enumerable: true,
        set(value) {
          const wrapped = wrapConstructor(value);

          Object.defineProperty(window, 'Xiangqiboard', {
            configurable: true,
            enumerable: true,
            writable: true,
            value: wrapped
          });

          window.__XIANGQI_BOARD_INSTANCES__ = window.__XIANGQI_BOARD_INSTANCES__ || [];
        },
        get() {
          return undefined;
        }
      });
    }
  } catch (error) {
    console.log('Board tracker setup error:', error);
  }

  if (typeof window.Xiangqiboard === 'function') {
    window.Xiangqiboard = wrapConstructor(window.Xiangqiboard);
    window.__XIANGQI_BOARD_INSTANCES__ = window.__XIANGQI_BOARD_INSTANCES__ || [];
  }
})();

/* ------------------------------------------------------------------ *
 * 2. Theme engine
 * ------------------------------------------------------------------ */
(function (window, document) {
  'use strict';

  if (window.XQTheme) {
    return;
  }

  const DEFAULT_BOARD = 'banco-cozy';
  const root = document.documentElement;

  // Static grid boards (lists of games / puzzles) that we can safely rebuild.
  const registry = new Map();

  // Set when a board + pieces pair is NOT a standard bundle (legacy / mixed saved themes).
  // Seeded from the <head> boot script so the very first render already uses the saved pair.
  let explicitPair = root.getAttribute('data-board-theme') && root.getAttribute('data-pieces-theme')
    ? { board: root.getAttribute('data-board-theme'), pieces: root.getAttribute('data-pieces-theme') }
    : null;
  let renderQueued = false;

  const byId = id => document.getElementById(id);
  const inputValue = id => {
    const el = byId(id);
    return el && el.value ? el.value : '';
  };
  const stored = key => {
    try { return localStorage.getItem(key) || ''; } catch (error) { return ''; }
  };
  const baseUrl = () => (inputValue('piecesUrl') || window.location.origin).replace(/\/+$/, '');
  const instanceStore = () => (window.__XIANGQI_BOARD_INSTANCES__ = window.__XIANGQI_BOARD_INSTANCES__ || []);

  /* ---------- theme resolution ---------- */

  function bundleMap() {
    const map = Object.assign({}, window.XQ_THEME_BUNDLES || {});
    document.querySelectorAll('.theme-bundle[data-board][data-pieces]').forEach(btn => {
      map[btn.dataset.board] = btn.dataset.pieces;
    });
    return map;
  }

  // banco-cozy -> cozy
  function piecesFor(board) {
    if (explicitPair && explicitPair.board === board) {
      return explicitPair.pieces;
    }
    return bundleMap()[board] || board.replace(/^banco-/, '');
  }

  function resolve() {
    const board = root.getAttribute('data-board-theme')
      || inputValue('boardTheme')
      || stored('guest_board_theme')
      || DEFAULT_BOARD;
    const pieces = piecesFor(board);
    const base = baseUrl();

    return {
      board,
      pieces,
      boardTheme: base + '/img/xiangqiboards/' + board + '.svg',
      pieceTheme: base + '/img/xiangqipieces/' + pieces + '/{piece}.svg'
    };
  }

  /* ---------- rendering ---------- */

  function forget(instance) {
    if (!instance) return;
    try {
      if (typeof instance.destroy === 'function') instance.destroy();
    } catch (error) {
      console.debug('Board destroy error:', error);
    }
    const store = instanceStore();
    const index = store.indexOf(instance);
    if (index > -1) store.splice(index, 1);
  }

  function mount(entry, cfg, key) {
    const el = byId(entry.id);
    if (!el || typeof window.Xiangqiboard !== 'function') return null;

    const instance = window.Xiangqiboard(entry.id, Object.assign({}, entry.options, {
      boardTheme: cfg.boardTheme,
      pieceTheme: cfg.pieceTheme
    }));

    if (instance) {
      instance.__xqManaged = true; // skipped by the "live board" refresh below
      if (typeof instance.resize === 'function') instance.resize();
    }

    entry.instance = instance;
    entry.key = key;
    return instance;
  }

  function remount(entry, cfg, key) {
    const old = entry.instance;

    if (old && typeof old.applyTheme === 'function') {
      try {
        old.applyTheme(cfg.boardTheme, cfg.pieceTheme);
        entry.key = key;
        return;
      } catch (error) {
        console.debug('applyTheme failed, rebuilding board:', error);
      }
    }

    forget(old);
    const el = byId(entry.id);
    if (el) el.innerHTML = '';
    mount(entry, cfg, key);
  }

  // Boards created by page scripts (game room, etc.): same behaviour as before.
  function liveInstances() {
    const seen = new Set();
    const list = [];
    const add = instance => {
      if (!instance || typeof instance !== 'object' || instance.__xqManaged || seen.has(instance)) return;
      if (!instance.__themeTrackerRegistered) {
        instance.__themeTrackerRegistered = true;
        instanceStore().push(instance);
      }
      seen.add(instance);
      list.push(instance);
    };

    add(window.board);
    instanceStore().slice().forEach(add);
    return list;
  }

  function refreshLive(instance, cfg) {
    try {
      if (typeof instance.applyTheme === 'function') {
        instance.applyTheme(cfg.boardTheme, cfg.pieceTheme);
        return;
      }

      if (instance.config) {
        instance.config.boardTheme = cfg.boardTheme;
        instance.config.pieceTheme = cfg.pieceTheme;
      }

      // Library has no applyTheme(): redraw the pieces from the current position so the
      // new pieceTheme is actually used (resize() alone does not re-render piece images).
      const pos = typeof instance.position === 'function' ? instance.position() : null;
      if (typeof instance.resize === 'function') instance.resize();
      if (pos && typeof instance.position === 'function') instance.position(pos, false);
    } catch (error) {
      console.log('Board theme update error for instance:', error);
    }
  }

  function renderAll() {
    const cfg = resolve();
    const key = cfg.board + '|' + cfg.pieces;

    registry.forEach((entry, id) => {
      if (!byId(id)) {          // card removed from the DOM
        forget(entry.instance);
        registry.delete(id);
        return;
      }
      if (entry.key !== key) remount(entry, cfg, key);
    });

    liveInstances().forEach(instance => refreshLive(instance, cfg));
  }

  // Coalesces bursts (attribute change + explicit call) into one render.
  function scheduleRender() {
    if (renderQueued) return;
    renderQueued = true;
    (window.requestAnimationFrame || window.setTimeout)(function () {
      renderQueued = false;
      renderAll();
    });
  }

  /* ---------- public API ---------- */

  function setTheme(board, pieces) {
    if (!board) return;

    explicitPair = pieces ? { board: board, pieces: pieces } : null;
    const resolvedPieces = piecesFor(board);

    document.querySelectorAll('#boardTheme').forEach(input => { input.value = board; });
    document.querySelectorAll('#piecesTheme').forEach(input => { input.value = resolvedPieces; });

    root.setAttribute('data-pieces-theme', resolvedPieces);
    root.setAttribute('data-board-theme', board); // also wakes the observer below
    scheduleRender();
  }

  function createBoard(id, options) {
    if (typeof options === 'string') options = { position: options };

    const cfg = resolve();
    const entry = { id: id, options: options || {}, instance: null, key: null };
    registry.set(id, entry);
    return mount(entry, cfg, cfg.board + '|' + cfg.pieces);
  }

  function go(event) {
    const el = event.currentTarget;
    const href = el.dataset.xqHref;
    event.preventDefault();
    if (!href) return;
    if (el.dataset.xqTarget === '_blank') {
      window.open(href, '_blank');
    } else {
      window.location.href = href;
    }
  }

  function bindLinks(scope) {
    (scope || document).querySelectorAll('[data-xq-href]:not([data-xq-bound])').forEach(el => {
      el.setAttribute('data-xq-bound', '1');
      el.addEventListener('click', go);
      el.addEventListener('auxclick', go);
    });
  }

  /**
   * Mounts every <div class="xq-grid-board" id data-fen data-orientation> that is not mounted yet,
   * and wires [data-xq-href] click targets. Safe to call repeatedly.
   */
  function mountAll(scope) {
    bindLinks(scope);
    if (typeof window.Xiangqiboard !== 'function') return; // library not loaded yet; retried on DOMContentLoaded

    (scope || document).querySelectorAll('.xq-grid-board:not([data-xq-mounted])').forEach(el => {
      if (!el.id) return;
      el.setAttribute('data-xq-mounted', '1');
      createBoard(el.id, {
        position: el.dataset.fen || 'start',
        orientation: el.dataset.orientation || 'red'
      });
    });
  }

  window.XQTheme = {
    set: setTheme,
    resolve: resolve,
    refresh: scheduleRender,
    create: createBoard,
    mountAll: mountAll
  };

  // Backwards compatible entry point (themeSelector / other pages still call it).
  window.updateBoardTheme = function () {
    const board = inputValue('boardTheme') || stored('guest_board_theme') || DEFAULT_BOARD;
    const pieces = inputValue('piecesTheme') || stored('guest_pieces_theme') || null;
    setTheme(board, pieces);
  };

  /* ---------- reactive part ---------- */

  // Anything that changes data-board-theme re-renders the boards.
  try {
    new MutationObserver(scheduleRender).observe(root, {
      attributes: true,
      attributeFilter: ['data-board-theme']
    });
  } catch (error) {
    console.log('Theme observer error:', error);
  }

  // One debounced resize handler for all grid boards (replaces a $(window).resize per board).
  let resizeTimer = null;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      registry.forEach(entry => {
        if (entry.instance && typeof entry.instance.resize === 'function') entry.instance.resize();
      });
    }, 60);
  });

  document.addEventListener('DOMContentLoaded', function () {
    const ensureMainBoardTracked = () => {
      if (typeof window.board === 'undefined' || !window.board) {
        return false;
      }

      const store = instanceStore();
      if (!window.board.__themeTrackerRegistered) {
        window.board.__themeTrackerRegistered = true;
        store.push(window.board);
      }

      return true;
    };

    // Try immediately and again shortly after in case the board initializes late
    ensureMainBoardTracked();
    setTimeout(ensureMainBoardTracked, 800);

    // The theme was already chosen in <head>; re-apply that same one to sync inputs and
    // any late boards. Never pick a different source here, or the board would visibly swap.
    const theme = resolve();
    setTheme(theme.board, theme.pieces);

    mountAll();
  });
})(window, document);
