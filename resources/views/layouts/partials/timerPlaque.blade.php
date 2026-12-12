{{--
    One side's clock, Ziga style: a round general's seal (帥 / 將) overlapping a dark wooden plank
    that holds the time, with a slim per-move bar underneath.
    Params: $timerSide ('red' | 'black'), $timerMine (bool: this is the viewer's own side)
    Element ids (#red-box, #red-clock, ...) are what the timer script in timer.blade.php drives.
    Colours come only from the theme tokens (see timer.blade.php), so every
    data-board-theme x data-pieces-theme pair restyles it.
--}}
<div id="{{ $timerSide }}-box" class="ptimer {{ $timerSide }}-glass paused-offline" data-side="{{ $timerSide }}" data-level="ok">
    <div class="pt-seal" aria-hidden="true"><span>{{ $timerSide === 'red' ? '帥' : '將' }}</span></div>
    <span id="{{ $timerSide }}-clock" class="clock" role="timer" aria-live="off" aria-label="{{ __('Thời gian') }}">10:00</span>
    <div class="pt-body">
        <div class="pt-head">
            <span class="label">{{ $timerSide === 'red' ? __("Đỏ") : __("Đen") }}</span>
            @if (!empty($timerMine))<span class="pt-you">{{ __("Bạn") }}</span>@endif
            <span class="pt-turn" aria-hidden="true"></span>
        </div>
        <div class="pt-move" title="{{ __('Thời gian mỗi nước') }}">
            <div class="pt-bar"><i id="{{ $timerSide }}-move-bar"></i></div>
            <span id="{{ $timerSide }}-move-clock" class="move-clock">2:00</span>
        </div>
    </div>
</div>
