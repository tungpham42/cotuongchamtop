@php
    $isFiltered = isset($_GET['loai']) && in_array($_GET['loai'], ['van-da-dau', 'co-the', 'the-co', 'ky-thu']);
    $boardCollection = $isFiltered ? $firstPageBoards : $boards;
    $shouldDisplay = $isFiltered || (Request::get('page') <= ceil($boards->total() / max($boards->perPage(), 1)));
@endphp

@if($shouldDisplay)
@include('layouts.partials.xqCards')
<span style="background-color: transparent; margin-top: -15px;" class="d-block w-100 pb-5 mb-5" id="van-dau"></span>
<div style="background-color: transparent" class="container-fluid puzzles px-0">
    <div class="container mx-auto px-3 pt-0">
        <div class="row my-0">
            <h2 class="xq-section-title">
                <span class="xq-section-title__icon"><i class="fas fa-trophy-alt"></i></span>
                <span class="xq-section-title__count">{{ $boardCollection->total() }}</span>
                <span>{{ __('ván cờ') }} <a class="animate showPromotion" href="{{ localized_url('app.dashboard') }}">{{ __('đang thi đấu') }}</a></span>
            </h2>
            {{ $boardCollection->links('vendor.pagination.boardVi') }}

            @foreach($boardCollection as $board)
            @php
                $route = room_url('room.watch', $board);
                $isMine = false;
                if (auth()->check() && !isset($board->result)) {
                    if (auth()->id() == $board->host_id) { $route = room_url('room.host', $board); $isMine = true; }
                    elseif (auth()->id() == $board->guest_id) { $route = room_url('room.guest', $board); $isMine = true; }
                }
                $orientation = str_contains($board->fen, ' r ') ? 'red' : 'black';
            @endphp
            <div class="col-xl-4 col-lg-4 col-md-6 col-sm-12 mb-4">
                @include('layouts.partials.xqBoardCard', ['variant' => 'live', 'index' => $loop->index])
            </div>
            @endforeach

            {{ $boardCollection->links('vendor.pagination.boardVi') }}
        </div>
    </div>
</div>
@include('layouts.partials.coup.previews')
<script>window.XQTheme && window.XQTheme.mountAll();</script>
@endif
