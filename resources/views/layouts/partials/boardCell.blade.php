<div id="ban-co" class="mx-auto mr-lg-0 h-auto"></div>
@if (($bodyClass ?? '') === 'home' && empty($roomCode))
{{--
    Reserve the finished board's space (board plus the two captured-piece trays) while #ban-co is
    still empty, so nothing jumps when the scripts draw it. Sizes mirror xiangqiboard*.js and
    capturedPieces; update them together.
--}}
<style>
    /* The status line above the board gets its text from script too. */
    #game-status:empty::before { content: "\00a0"; }
    #ban-co:empty {
        min-height: var(--xq-board-h, 442px);
        margin-top: calc(var(--xq-captured-size) + 10px) !important;
        margin-bottom: calc(var(--xq-captured-size) + 20px) !important;
    }
</style>
<script>
(function () {
    var el = document.getElementById('ban-co');
    el.style.setProperty('--xq-board-h', (Math.floor((el.offsetWidth - 15) / 9) * 10 + 42) + 'px');
})();
</script>
@endif
@include('layouts.partials.themeSelector')
{{-- @include('layouts.partials.analyzeBtn') --}}
