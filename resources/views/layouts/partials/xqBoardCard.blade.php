{{--
    Shared board card for boards.blade.php (live) and playedBoards.blade.php (finished).
    Expects: $board, $route, $orientation, $variant ('live'|'played'), optional $isMine, $index.
    Colours come from the --xq-* tokens, so the card follows data-board-theme / data-pieces-theme.
--}}
@php
    $isPlayed = ($variant ?? 'live') === 'played';
    $isMine = $isMine ?? false;
@endphp
<article class="xq-card xq-rise" style="--xq-i: {{ $index ?? 0 }};" @if($isPlayed) data-result="{{ $board->result }}" @endif>
    <div class="xq-card__board royal-board-wrapper" data-xq-href="{{ $route }}" data-xq-target="_blank">
        {{-- Mounted by XQTheme.mountAll(); board + pieces follow <html data-board-theme> --}}
        <div id="board-{{ $board->code }}" class="xq-grid-board" data-fen="{{ $board->fen }}" data-orientation="{{ $orientation }}" @if ($board->is_hidden_pieces) data-coup-hidden="{{ implode(',', $board->hiddenGame()->hiddenSquares()) }}" @endif style="width: 100%; height: auto;"></div>

        @if($isPlayed)
            @switch ($board->result)
                @case('-1')
                    <span class="xq-chip xq-chip--float xq-chip--black-win"><i class="fas fa-flag"></i> {{ __('Đen thắng') }}</span>
                    @break
                @case('0')
                    <span class="xq-chip xq-chip--float xq-chip--draw"><i class="fas fa-handshake"></i> {{ __('Hòa') }}</span>
                    @break
                @case('1')
                    <span class="xq-chip xq-chip--float xq-chip--red-win"><i class="fas fa-trophy"></i> {{ __('Đỏ thắng') }}</span>
                    @break
            @endswitch
        @else
            <span class="xq-chip xq-chip--float xq-chip--live"><i class="xq-dot"></i> {{ __('đang thi đấu') }}</span>
        @endif

        <span class="xq-card__cta" aria-hidden="true"><i class="fas {{ $isMine ? 'fa-play' : 'fa-eye' }}"></i></span>
    </div>

    <div class="xq-card__body">
        <a href="{{ $route }}" target="_blank" class="xq-card__title" title="{{ $board->name }}">{{ $board->name }}</a>

        <div class="xq-versus">
            <div class="xq-player xq-player--host">
                <span class="xq-player__name host-title">{!! $userPresenter->renderPlayerName($board->host_id, true) !!}</span>
                <i class="xq-dot xq-dot--red" aria-hidden="true"></i>
            </div>
            <span class="xq-vs">VS</span>
            <div class="xq-player xq-player--guest">
                <i class="xq-dot xq-dot--black" aria-hidden="true"></i>
                <span class="xq-player__name guest-title">{!! $userPresenter->renderPlayerName($board->guest_id, true) !!}</span>
            </div>
        </div>

        <div class="xq-card__meta">
            <span class="xq-chip xq-chip--muted"><i class="fas fa-clock"></i> {{ $board->modified_at }}</span>
            @unless($isPlayed)
                <span class="xq-chip xq-turn">
                    <i class="fas fa-play"></i> {{ __('Tới lượt') }}
                    @if (str_contains($board->fen, ' r '))
                        <span class="red-side">{{ __('Đỏ') }}</span>
                    @elseif (str_contains($board->fen, ' b '))
                        <span class="black-side">{{ __('Đen') }}</span>
                    @endif
                    {{ __('đi') }}
                </span>
            @endunless
        </div>
    </div>
</article>
