@php
    $isFiltered = isset($_GET['loai']) && in_array($_GET['loai'], ['co-the', 'van-dau', 'the-co', 'ky-thu']);
    $boardCollection = $isFiltered ? $firstPagePlayedBoards : $playedBoards;
    $shouldDisplay = $isFiltered || (Request::get('page') <= ceil($playedBoards->total() / max($playedBoards->perPage(), 1)));
    $anchorId = $isFiltered ? 'van-dau' : 'van-da-dau';
@endphp

@if($shouldDisplay)
@include('layouts.partials.xqCards')
<span style="background-color: transparent; margin-top: -70px;" class="d-block w-100 pb-5 mb-5" id="{{ $anchorId }}"></span>
<div style="background-color: transparent" class="container-fluid puzzles px-0">
    <div class="container mx-auto px-3 pt-0">
        <div class="row my-0">
            <h2 class="xq-section-title">
                <span class="xq-section-title__icon"><i class="fas fa-archive"></i></span>
                <span class="xq-section-title__count">{{ $boardCollection->total() }}</span>
                <span>{{ __("ván cờ") }} <a class="stopPromotion" href="{{ localized_url('app.history') }}">{{ __("đã đấu xong") }}</a></span>
            </h2>
            {{ $boardCollection->links('vendor.pagination.playedBoardVi') }}

            @foreach($boardCollection as $board)
            @php
                $route = room_url('room.watch', $board);
                $orientation = str_contains($board->fen, ' r ') ? 'red' : 'black';
            @endphp
            <div class="col-xl-4 col-lg-4 col-md-6 col-sm-12 mb-4">
                @include('layouts.partials.xqBoardCard', ['variant' => 'played', 'index' => $loop->index])
            </div>
            @endforeach

            {{ $boardCollection->links('vendor.pagination.playedBoardVi') }}
        </div>
    </div>
</div>
@include('layouts.partials.coup.previews')
<script>window.XQTheme && window.XQTheme.mountAll();</script>
@endif
