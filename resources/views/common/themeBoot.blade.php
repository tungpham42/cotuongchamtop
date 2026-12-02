{{--
    Resolves the board + pieces theme in <head>, before the first paint, so nothing is ever
    drawn with the default theme and then swapped. This is the ONLY place that decides
    which saved theme wins:
      1. signed in, with a theme chosen on the account
      2. the choice stored in this browser
      3. the legacy account value, then the default bundle (config/xq_themes.php)
    Everything else reads <html data-board-theme data-pieces-theme> / window.XQ_THEME.
--}}
@php
    $xqBundles = config('xq_themes.bundles', []);
    $xqDefaultTheme = $xqBundles[config('xq_themes.default', 'default')] ?? ['board' => 'banco-cozy', 'pieces' => 'cozy'];
    $xqBundleMap = collect($xqBundles)->pluck('pieces', 'board');
    $xqPiecesThemes = collect($xqBundles)->pluck('pieces')->unique()->values();
    $xqAccountTheme = auth()->check()
        ? ['board' => (string) auth()->user()->board_theme, 'pieces' => (string) auth()->user()->pieces_theme]
        : null;
    $xqAccountChosen = $xqAccountTheme
        && in_array($xqAccountTheme['board'], \App\Http\Requests\ChangeUserInterfaceRequest::BOARD_THEMES, true);
@endphp
<script>
(function () {
    var bundles = @json($xqBundleMap);
    var piecesThemes = @json($xqPiecesThemes);
    var fallback = @json($xqDefaultTheme);
    var account = @json($xqAccountTheme);
    var accountChosen = @json($xqAccountChosen);

    function stored(key) {
        try {
            var value = localStorage.getItem(key);
            return value && /^[\w-]+$/.test(value) ? value : '';
        } catch (e) { return ''; }
    }

    var local = { board: stored('guest_board_theme'), pieces: stored('guest_pieces_theme') };
    // A stored guest pieces theme that is not a bundle's pieces in config/xq_themes.php
    // is stale or tampered: discard the whole local choice and use the fallback.
    if (local.pieces && piecesThemes.indexOf(local.pieces) === -1) {
        local = fallback;
    }
    if (account.pieces && piecesThemes.indexOf(account.pieces) === -1) {
        account = fallback;
    }
    var source = accountChosen ? account
        : local.board ? local
        : account && account.board ? account
        : fallback;
    var theme = {
        board: source.board,
        pieces: source.pieces || bundles[source.board] || source.board.replace(/^banco-/, '')
    };

    window.XQ_THEME_BUNDLES = bundles;
    window.XQ_THEME = theme;
    document.documentElement.setAttribute('data-board-theme', theme.board);
    document.documentElement.setAttribute('data-pieces-theme', theme.pieces);
})();
</script>
