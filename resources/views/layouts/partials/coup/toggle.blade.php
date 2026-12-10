{{--
    "Cờ úp" switch: rooms created (and matches searched for) while it is on are Cờ úp rooms.
    Room-creating scripts read window.xqHiddenPieces(). The choice is remembered per browser.
--}}
<div class="xq-coup-toggle custom-control custom-switch d-inline-block my-2">
    <input type="checkbox" class="custom-control-input" id="xq-coup-switch">
    <label class="custom-control-label font-weight-bold" for="xq-coup-switch">{{ __('Cờ úp') }}</label>
</div>
<script>
    (function () {
        var box = document.getElementById('xq-coup-switch');
        try { box.checked = localStorage.getItem('xq.hiddenPieces') === '1'; } catch (e) { /* not remembered */ }
        box.addEventListener('change', function () {
            try { localStorage.setItem('xq.hiddenPieces', box.checked ? '1' : '0'); } catch (e) { /* not remembered */ }
        });
        window.xqHiddenPieces = function () { return box.checked ? 1 : 0; };
    })();
</script>
