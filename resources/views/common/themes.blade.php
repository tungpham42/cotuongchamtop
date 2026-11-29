@php
    // Defaults come from the Default theme bundle (config/xq_themes.php).
    $defaultBundle = config('xq_themes.bundles.' . config('xq_themes.default', 'default'), ['board' => 'banco-cozy', 'pieces' => 'cozy']);
@endphp
@if (auth()->check())
<input type="hidden" name="boardTheme" id="boardTheme" value="{{ auth()->user()->board_theme ?: $defaultBundle['board'] }}" >
<input type="hidden" name="piecesTheme" id="piecesTheme" value="{{ auth()->user()->pieces_theme ?: $defaultBundle['pieces'] }}" >
@else
<input type="hidden" name="boardTheme" id="boardTheme" value="{{ $defaultBundle['board'] }}" >
<input type="hidden" name="piecesTheme" id="piecesTheme" value="{{ $defaultBundle['pieces'] }}" >
@endif

<script>
// Copy the theme resolved in <head> (common/themeBoot) into every theme input, including the
// theme selector's form, before any board script reads them.
(function () {
    var theme = window.XQ_THEME;
    if (!theme) return;
    document.querySelectorAll('[id="boardTheme"]').forEach(function (input) { input.value = theme.board; });
    document.querySelectorAll('[id="piecesTheme"]').forEach(function (input) { input.value = theme.pieces; });
})();
</script>
