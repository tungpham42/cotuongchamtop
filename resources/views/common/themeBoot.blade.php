{{--
    Resolves the board + pieces theme in <head>, before the first paint, so nothing is ever
    drawn with the default theme and then swapped. This is the ONLY place that decides
    which saved theme wins:
      1. signed in, the theme saved on the account
      2. the choice stored in this browser
      3. the default bundle (config/xq_themes.php)
    A saved theme counts only if its board and pieces both belong to a bundle; anything else
    (empty, legacy, stale, tampered) is skipped and the next source is tried.
    Everything else reads <html data-board-theme data-pieces-theme> / window.XQ_THEME.
--}}
@php
    $xqBundles = config('xq_themes.bundles', []);
    $xqDefaultTheme = $xqBundles[config('xq_themes.default', 'default')] ?? ['board' => 'banco-cozy', 'pieces' => 'cozy'];
    $xqBundleMap = collect($xqBundles)->pluck('pieces', 'board');
    $xqAccountTheme = auth()->check()
        ? ['board' => (string) auth()->user()->board_theme, 'pieces' => (string) auth()->user()->pieces_theme]
        : null;
@endphp
<script>
(function () {
    var bundles = @json($xqBundleMap);
    var fallback = @json($xqDefaultTheme);
    var account = @json($xqAccountTheme); // null for guests

    var piecesThemes = Object.keys(bundles).map(function (board) { return bundles[board]; });

    function stored(key) {
        try {
            return localStorage.getItem(key) || '';
        } catch (e) { return ''; }
    }

    // Returns a complete { board, pieces } pair, or null if the saved value is not usable.
    function usable(saved) {
        if (!saved || !Object.prototype.hasOwnProperty.call(bundles, saved.board)) return null;
        var pieces = saved.pieces || bundles[saved.board];
        return piecesThemes.indexOf(pieces) === -1 ? null : { board: saved.board, pieces: pieces };
    }

    var theme = usable(account)
        || usable({ board: stored('guest_board_theme'), pieces: stored('guest_pieces_theme') })
        || fallback;

    window.XQ_THEME_BUNDLES = bundles;
    window.XQ_THEME = theme;
    document.documentElement.setAttribute('data-board-theme', theme.board);
    document.documentElement.setAttribute('data-pieces-theme', theme.pieces);
@if (($bodyClass ?? '') === 'home')

    /* The board image is the largest paint on these pages; Xiangqiboard only asks for it after
       all scripts have run, so start the download now. The URL must match theme-manager.js. */
    var preload = document.createElement('link');
    preload.rel = 'preload';
    preload.as = 'image';
    preload.setAttribute('fetchpriority', 'high');
    preload.href = @json(rtrim(url('/'), '/')) + '/img/xiangqiboards/' + theme.board + '.svg';
    document.head.appendChild(preload);
@endif
})();
</script>
