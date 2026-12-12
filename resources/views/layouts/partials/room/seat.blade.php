{{--
    One player "seat" of the room table (Ziga-style side panel).
    Params:
      $seatSide    'red' | 'black'  colour of the pieces this seat plays
      $seatUserId  ?int             user sitting here (null: waiting / anonymous / practice)
      $seatMe      bool             the viewer's own seat (gets the resign button)
      $seatWaiting bool             show the "waiting for opponent" state when nobody sits here
      $seatResignStep ?string       tour step number; when set (own seat only) the resign button is rendered

    JS hooks (room_master):
      [data-seat="red|black"]          .is-turn is toggled by updateTurnBanner()
      [data-seat-player="red|black"]   avatar + name HTML, refreshed by updatePlayersTitle()
      #resign                          resign button (only rendered on the viewer's own seat)

    Clock: the Ziga-style plaque sits under the name (timerPlaque). The clock styles + script are
    rendered once per page by layouts.partials.timer (@once) and follow .is-turn on these seats.
--}}
@php
    $seatSide    = ($seatSide ?? 'red') === 'black' ? 'black' : 'red';
    $seatMe      = !empty($seatMe);
    $seatWaiting = !empty($seatWaiting);
    $seatUser    = !empty($seatUserId) ? \App\Models\User::find($seatUserId) : null;
    $seatSeal    = $seatSide === 'red' ? '帥' : '將';
    $seatLabel   = $seatSide === 'red' ? __('Đỏ') : __('Đen');
    $seatElo     = $seatUser ? $userPresenter->renderElo($seatUser->id) : null;
@endphp
<section class="zg-seat zg-seat--{{ $seatMe ? 'me' : 'opp' }} zg-seat--{{ $seatSide }}"
         data-seat="{{ $seatSide }}" data-me="{{ $seatMe ? 1 : 0 }}" data-filled="{{ $seatUser ? 1 : 0 }}"
         aria-label="{{ $seatLabel }}">

    <div class="zg-avatar">
        <span class="zg-ring" aria-hidden="true"></span>
        <div class="zg-player" data-seat-player="{{ $seatSide }}">
            @if ($seatUser)
                {!! $userPresenter->renderPlayerName($seatUser->id, true) !!}
            @else
                <span class="zg-seal-avatar" aria-hidden="true">{{ $seatSeal }}</span>
                <span class="zg-player-name">
                    @if ($seatMe)
                        {{ __('Bạn') }}
                    @elseif ($seatWaiting)
                        {!! $userPresenter->renderPlayerName(null, true) !!}
                    @else
                        {{ __('Đối thủ') }}
                    @endif
                </span>
            @endif
        </div>
    </div>

    @include('layouts.partials.timerPlaque', ['timerSide' => $seatSide, 'timerMine' => $seatMe])

    <div class="zg-meta">
        <span class="zg-side-chip" title="{{ $seatLabel }}"><span class="zg-seal" aria-hidden="true">{{ $seatSeal }}</span> {{ $seatLabel }}</span>
        @if ($seatElo)
            <span class="zg-elo" title="Elo">Elo {{ $seatElo }}</span>
        @endif
    </div>

    @if (!$seatUser && !$seatMe && $seatWaiting)
        <p class="zg-wait" role="status"><i class="fas fa-circle-notch fa-spin"></i> {{ __('Đang chờ đối thủ vào phòng...') }}</p>
    @endif

    @if ($seatMe && !empty($seatResignStep))
        <div class="zg-actions">
            <a data-step="{{ $seatResignStep }}" data-intro="{{ __('Ấn vào đây nếu bạn không biết đi nước nào') }}" id="resign" class="zg-btn zg-btn--resign" href="#" role="button"><i class="fad fa-flag"></i> <span>{{ __('Bỏ cuộc') }}</span></a>
        </div>
    @endif
</section>

{{-- Clock styles + script: output once, however many seats include this partial. --}}
@include('layouts.partials.timer')
