{{--
    "Waiting for the opponent" gate, drawn on top of the board (boardOverlay slot of room_master).

    Params:
      $seatsReady  bool          both seats are already filled -> the gate renders hidden
      $mySide      'red'|'black' the viewer's own colour (the general shown on the "you" side)

    Styling : public/css/zg-start-gate.css  (theme tokens only, no hard-coded colours)
    Behaviour: public/js/zg-start-gate.js   (piece images, "joined" state, waiting timer, centring)

    Hooks kept for room_master:
      #zg-start-gate   `d-none` is toggled by syncStartGate(); the CSS fades the gate out after a
                       short "opponent joined" beat instead of cutting it off.
--}}
@php
    $gateMe  = ($mySide ?? 'red') === 'black' ? 'black' : 'red';
    $gateOpp = $gateMe === 'red' ? 'black' : 'red';
@endphp
<div id="zg-start-gate" class="zg-gate {{ !empty($seatsReady) ? 'd-none' : '' }}"
     data-state="waiting" data-me="{{ $gateMe }}"
     data-piece-base="{{ asset('img/xiangqipieces') }}"
     role="status" aria-live="polite">

    <div class="zg-gate__duel" aria-hidden="true">
        <div class="zg-gate__side zg-gate__side--me">
            <span class="zg-gate__token">
                <img class="zg-gate__piece" data-piece="{{ $gateMe === 'red' ? 'rK' : 'bK' }}" alt="" width="64" height="64" decoding="async">
                <span class="zg-gate__badge"></span>
            </span>
            <span class="zg-gate__tag">{{ __('Bạn') }}</span>
        </div>

        <span class="zg-gate__vs">VS</span>

        <div class="zg-gate__side zg-gate__side--opp">
            <span class="zg-gate__token">
                <span class="zg-gate__aura"></span>
                <img class="zg-gate__piece" data-piece="{{ $gateOpp === 'red' ? 'rK' : 'bK' }}" alt="" width="64" height="64" decoding="async">
                <span class="zg-gate__badge"></span>
            </span>
            <span class="zg-gate__tag">{{ __('Đối thủ') }}</span>
        </div>
    </div>

    <p class="zg-gate__title">
        <span class="zg-gate__title-wait">{{ __('Đang chờ đối thủ vào phòng...') }}</span>
        <span class="zg-gate__title-ready">{{ __('Đối thủ đã vào phòng!') }}</span>
    </p>
    <p class="zg-gate__hint">{{ __('Ván đấu và đồng hồ chỉ bắt đầu khi đủ 2 người chơi.') }}</p>

    <div class="zg-gate__foot" aria-hidden="true">
        <span class="zg-gate__beads"><i></i><i></i><i></i></span>
        <span class="zg-gate__clock" data-gate-clock>0:00</span>
    </div>
</div>
