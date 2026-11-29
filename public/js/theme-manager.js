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

// Global function to update board theme (propagates to every tracked board instance)
window.updateBoardTheme = function () {
  try {
    let boardTheme = document.getElementById('boardTheme')?.value || 'banco-cozy';
    let piecesTheme = document.getElementById('piecesTheme')?.value || 'cozy';

    // Lets themes.css colour the notation margin / frame to match the active board
    document.documentElement.setAttribute('data-board-theme', boardTheme);
    const piecesUrlRaw = document.getElementById('piecesUrl')?.value || window.location.origin;
    const baseUrl = piecesUrlRaw.replace(/\/+$/, '');

    console.log('Updating board theme:', boardTheme, piecesTheme);

    const newBoardTheme = baseUrl + '/img/xiangqiboards/' + boardTheme + '.svg';
    const newPieceTheme = baseUrl + '/img/xiangqipieces/' + piecesTheme + '/{piece}.svg';

    const store = window.__XIANGQI_BOARD_INSTANCES__ = window.__XIANGQI_BOARD_INSTANCES__ || [];
    const uniqueBoards = [];
    const seenBoards = new Set();

    const addBoardInstance = instance => {
      if (!instance || typeof instance !== 'object') {
        return;
      }

      if (!instance.__themeTrackerRegistered) {
        instance.__themeTrackerRegistered = true;
        store.push(instance);
      }

      if (seenBoards.has(instance)) {
        return;
      }

      seenBoards.add(instance);
      uniqueBoards.push(instance);
    };

    if (typeof window.board !== 'undefined' && window.board) {
      addBoardInstance(window.board);
    }

    store.forEach(addBoardInstance);

    const refreshInstance = instance => {
      try {
        if (typeof instance.applyTheme === 'function') {
          instance.applyTheme(newBoardTheme, newPieceTheme);
        } else if (instance.config) {
          instance.config.boardTheme = newBoardTheme;
          instance.config.pieceTheme = newPieceTheme;
          if (typeof instance.resize === 'function') instance.resize();
        }
      } catch (instanceError) {
        console.log('Board theme update error for instance:', instanceError);
      }
    };

    if (uniqueBoards.length === 0) {
      console.log('No Xiangqi boards registered yet; new theme will apply on future boards.');
    }

    uniqueBoards.forEach(refreshInstance);
  } catch (error) {
    console.log('Theme update error:', error);
  }
};

// Simple DOMContentLoaded listener - no observers to avoid conflicts
document.addEventListener('DOMContentLoaded', function () {
  console.log('Theme manager loaded');

  const ensureMainBoardTracked = () => {
    if (typeof window.board === 'undefined' || !window.board) {
      return false;
    }

    const store = window.__XIANGQI_BOARD_INSTANCES__ = window.__XIANGQI_BOARD_INSTANCES__ || [];
    if (!window.board.__themeTrackerRegistered) {
      window.board.__themeTrackerRegistered = true;
      store.push(window.board);
    }

    return true;
  };

  // Try immediately and again shortly after in case the board initializes late
  ensureMainBoardTracked();
  setTimeout(ensureMainBoardTracked, 800);

  // For guest users, automatically apply localStorage themes
  const hasGuestBoardTheme = localStorage.getItem('guest_board_theme');
  const hasGuestPiecesTheme = localStorage.getItem('guest_pieces_theme');

  if (hasGuestBoardTheme || hasGuestPiecesTheme) {
    console.log('Found guest themes in localStorage, applying...');

    // Update hidden inputs to reflect localStorage values
    if (hasGuestBoardTheme && document.getElementById('boardTheme')) {
      document.getElementById('boardTheme').value = hasGuestBoardTheme;
    }

    if (hasGuestPiecesTheme && document.getElementById('piecesTheme')) {
      document.getElementById('piecesTheme').value = hasGuestPiecesTheme;
    }

    // Page scripts initialize the boards before DOMContentLoaded.
    window.updateBoardTheme();
  }
});
