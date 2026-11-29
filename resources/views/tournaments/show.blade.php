@extends('layouts.app')

@section('meta_description', $tournament->description ?? 'Giải đấu cờ tướng hấp dẫn.')

@section('og_image', $tournament->cover_photo ? asset('storage/' . $tournament->cover_photo) : asset('img/1200x630.jpg'))
@section('og_image_width', '1200')
@section('og_image_height', '630')

@section('content')
@include('tournaments._theme')
<div class="container mt-4">
    <div class="mb-3">
        <a href="{{ localized_url('tournaments.index') }}" class="btn xqt-btn-ghost"><i class="fad fa-arrow-left"></i> {{ __('Quay lại') }}</a>
    </div>

    <div class="xqt-panel mb-4">
        @if($tournament->cover_photo)
            <div style="width: 100%; aspect-ratio: 16/9; background-image: url('{{ asset('storage/' . $tournament->cover_photo) }}'); background-size: cover; background-position: center; border-bottom: 2px solid var(--xq-accent);">
            </div>
        @endif

        <div class="card-body p-4">
            <h2 class="xqt-heading">
                {{ $tournament->name }}
                @if($tournament->status === 'cancelled')
                    <span class="xqt-badge xqt-badge-cancelled ml-2">{{ __('Đã Hủy') }}</span>
                @endif
            </h2>
            <p class="xqt-text">{{ $tournament->description }}</p>

            <div class="row mt-4 xqt-muted">
                <div class="col-md-2">
                    <p>
                        <i class="fad fa-user-crown" style="color: var(--xq-accent-lo);"></i> <strong>{{ __('Người tạo:') }}</strong>
                        @if($tournament->creator)
                            <a href="{{ localized_url('app.player', ['id' => $tournament->creator->id]) }}" class="xqt-link">
                                {{ $tournament->creator->name }}
                            </a>
                        @else
                            <span class="xqt-text">{{ __('Hệ thống') }}</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-2">
                    <p><i class="fad fa-calendar" style="color: var(--xq-accent-lo);"></i> <strong>{{ __('Khởi tranh:') }}</strong> {{ \Carbon\Carbon::parse($tournament->start_date)->format('d/m/Y h:i:s A') }}</p>
                </div>
                <div class="col-md-2">
                    <p><i class="fad fa-users" style="color: var(--xq-accent-lo);"></i> <strong>{{ __('Số lượng:') }}</strong> {{ $tournament->users->count() }} / {{ $tournament->max_players }}</p>
                </div>
                <div class="col-md-6 text-right">
                    @if(auth()->check())
                        @php
                            $isJoined = $tournament->users->contains(auth()->id());
                            $isOpen = $tournament->status === 'open';
                            $isCancelled = $tournament->status === 'cancelled';
                            $isFull = $tournament->users->count() >= $tournament->max_players;
                        @endphp

                        @if($isJoined && !$isCancelled)
                            <button class="btn d-inline-block xqt-btn-muted" disabled>
                                <i class="fad fa-check-circle" style="color: var(--xq-accent);"></i> {{ __('Đã tham gia') }}
                            </button>
                        @elseif($isOpen && !$isFull)
                            <form action="{{ localized_url('tournaments.join', ['slug' => $tournament->slug]) }}" method="POST" class="d-inline-block">
                                @csrf
                                <button type="submit" class="btn xqt-btn-join pulse-red">
                                    <i class="fad fa-sign-in-alt"></i> {{ __('Tham gia') }}
                                </button>
                            </form>
                        @elseif($isOpen && $isFull)
                            <button class="btn d-inline-block xqt-btn-muted" disabled>
                                <i class="fad fa-users-slash"></i> {{ __('Đã đầy') }}
                            </button>
                        @endif

                        {{-- Action Buttons cho Creator/Admin --}}
                        @if(auth()->user()->is_admin || $tournament->user_id === auth()->id())
                            <span class="xqt-divider mx-2">|</span>

                            @if($isOpen && $tournament->users->count() >= 2)
                            <form action="{{ localized_url('tournaments.generate', ['slug' => $tournament->slug]) }}" method="POST" class="d-inline-block">
                                @csrf
                                <button type="submit" class="btn btn-success font-weight-bold pulse">
                                    <i class="fad fa-sitemap"></i> {{ __('Bốc thăm') }}
                                </button>
                            </form>
                            @endif

                            <a href="{{ localized_url('tournaments.edit', ['slug' => $tournament->slug]) }}" class="btn xqt-btn-gold d-inline-block">
                                <i class="fad fa-edit"></i>
                            </a>

                            {{-- Logic Xóa hoặc Hủy --}}
                            @if($tournament->status === 'open')
                                @if($tournament->users->count() <= 1)
                                    <form action="{{ localized_url('tournaments.destroy', ['slug' => $tournament->slug]) }}" method="POST" class="d-inline-block delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn xqt-btn-danger" title="{{ __('Xóa vĩnh viễn') }}">
                                            <i class="fad fa-trash-alt"></i>
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ localized_url('tournaments.cancel', ['slug' => $tournament->slug]) }}" method="POST" class="d-inline-block cancel-form">
                                        @csrf
                                        <button type="submit" class="btn xqt-btn-warn" title="{{ __('Hủy giải đấu') }}">
                                            <i class="fad fa-ban"></i>
                                        </button>
                                    </form>
                                @endif
                            @elseif($tournament->status === 'cancelled')
                                <form action="{{ localized_url('tournaments.destroy', ['slug' => $tournament->slug]) }}" method="POST" class="d-inline-block delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn xqt-btn-danger" title="{{ __('Xóa vĩnh viễn (Đã Hủy)') }}">
                                        <i class="fad fa-trash-alt"></i>
                                    </button>
                                </form>
                            @endif
                        @endif
                    @else
                        <div class="xqt-lock">
                            <span class="small mr-3 ml-2 xqt-text"><i class="fad fa-lock-alt"></i> {{ __('Yêu cầu tài khoản') }}</span>
                            <a href="{{ localized_url('register') }}" class="btn btn-sm mr-2 xqt-btn-gold pulse-gold">
                                <i class="fad fa-user-plus"></i> {{ __('Đăng ký') }}
                            </a>
                            <a href="{{ localized_url('login') }}" class="btn btn-sm xqt-btn-ghost">
                                {{ __('Đăng nhập') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- DANH SÁCH NGƯỜI CHƠI --}}
    <div class="xqt-panel mb-4">
        <div class="xqt-panel-head">
            <h5><i class="fad fa-users-cog"></i> {{ __('Danh sách kỳ thủ đã đăng ký') }}</h5>
        </div>
        <div class="card-body p-0">
            @if($tournament->users->count() > 0)
                <div class="table-responsive">
                    <table class="table table-borderless xqt-table">
                        <thead>
                            <tr>
                                <th class="pl-4">#</th>
                                <th>{{ __('Tên kỳ thủ') }}</th>
                                <th>{{ __('Elo') }}</th>
                                <th>{{ __('Thời gian đăng ký') }}</th>
                                <th class="pr-4 text-right">{{ __('Trạng thái') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tournament->users as $index => $player)
                                <tr>
                                    <td class="pl-4 align-middle"><span class="xqt-rank">{{ $index + 1 }}</span></td>
                                    <td class="align-middle">
                                        <a href="{{ localized_url('app.player', ['id' => $player->id]) }}" class="xqt-link">
                                            {{ $player->name }}
                                        </a>
                                    </td>
                                    <td class="xqt-elo align-middle">{{ intval($player->elo) }}</td>
                                    <td class="align-middle xqt-muted">{{ $player->pivot->created_at->format('d/m/Y h:i A') }}</td>
                                    <td class="pr-4 text-right align-middle">
                                        @if($player->last_seen_at && \Carbon\Carbon::parse($player->last_seen_at)->diffInMinutes() < 5)
                                            <span class="badge-status badge-online"><i class="fad fa-circle"></i> Online</span>
                                        @else
                                            <span class="badge-status badge-offline"><i class="fad fa-circle"></i> Offline</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="xqt-empty">
                    <i class="fad fa-box-open fa-2x"></i>
                    <p class="mb-0 mt-2 xqt-text">{{ __('Chưa có kỳ thủ nào tham gia giải đấu này.') }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- SƠ ĐỒ THI ĐẤU --}}
    @if($tournament->status !== 'open' && $rounds->count() > 0)
        <h4 class="xqt-heading mb-4">
            <i class="fad fa-sitemap"></i> {{ __('Sơ đồ thi đấu') }}
        </h4>

        <div class="xqt-bracket bracket-container custom-scrollbar d-flex flex-nowrap">

            @foreach($rounds as $roundNumber => $matches)
                <div class="xqt-round bracket-round d-flex flex-column">
                    <h6 class="xqt-round-title h5">{{ __('Vòng') }} {{ $roundNumber }}</h6>

                    <div class="matches-wrapper d-flex flex-column flex-grow-1" style="justify-content: space-around; gap: 1rem;">
                        @foreach($matches as $match)
                            @php
                                $hostIsWinner = $match->result === 1;
                                $guestIsWinner = $match->result === -1;
                            @endphp
                            <div class="xqt-match">
                                <div class="xqt-side {{ $hostIsWinner ? 'xqt-winner' : '' }}">
                                    <span class="xqt-seal xqt-seal-r">帥</span>
                                    <span class="xqt-name">{{ $match->host->name ?? __('Chờ đối thủ...') }}</span>
                                    @if($hostIsWinner) <i class="fad fa-crown"></i> @endif
                                </div>

                                <div class="xqt-side {{ $guestIsWinner ? 'xqt-winner' : '' }}">
                                    <span class="xqt-seal xqt-seal-b">將</span>
                                    <span class="xqt-name">{{ $match->guest->name ?? __('Chờ đối thủ...') }}</span>
                                    @if($guestIsWinner) <i class="fad fa-crown"></i> @endif
                                </div>

                                @php
                                    $roomUrl = localized_url('room.watch', ['code' => $match->code]);
                                    if (auth()->check()) {
                                        if (auth()->id() === $match->host_id && $match->result === null) {
                                            $roomUrl = localized_url('room.red', ['code' => $match->code]);
                                        } elseif (auth()->id() === $match->guest_id && $match->result === null) {
                                            $roomUrl = localized_url('room.black', ['code' => $match->code]);
                                        } elseif ($match->result !== null) {
                                            $roomUrl = localized_url('room.watch', ['code' => $match->code]);
                                        }
                                    }
                                @endphp

                                <a href="{{ $roomUrl }}" class="xqt-room-link bracket-room-link">
                                    @if(is_null($match->result))
                                        <i class="fad fa-mouse"></i> {{ __('Vào phòng đấu') }}
                                    @else
                                        <i class="fad fa-archive"></i> {{ __('Xem kết quả') }}
                                    @endif
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

        </div>
    @else
        <div class="xqt-panel xqt-empty mt-4">
            <i class="fad fa-project-diagram fa-4x mb-3" style="color: var(--xq-accent); filter: drop-shadow(0 0 10px rgba(var(--xq-glow-rgb), .5));"></i>
            <h5 class="xqt-heading">{{ __('Sơ đồ giải đấu chưa được tạo.') }}</h5>
            <p class="xqt-text mb-0">{{ __('Sơ đồ sẽ xuất hiện khi giải đấu bắt đầu và bốc thăm hoàn tất.') }}</p>
        </div>
    @endif
</div>
<script>
    $(document).ready(function() {
        $('.delete-form').on('submit', function(e) {
            e.preventDefault();
            var form = this;
            bootbox.confirm({
                message: "{{ __('Giải đấu sẽ bị xóa vĩnh viễn khỏi hệ thống. Bạn có chắc chắn?') }}",
                centerVertical: true,
                buttons: {
                    confirm: { label: '{{ __("Có, Xóa") }}', className: 'btn-danger' },
                    cancel: { label: '{{ __("Hủy thao tác") }}', className: 'btn-dark' }
                },
                callback: function(result) {
                    if (result) form.submit();
                }
            });
        });

        $('.cancel-form').on('submit', function(e) {
            e.preventDefault();
            var form = this;
            bootbox.confirm({
                message: "{{ __('Giải đấu này đã có người đăng ký. Bạn có chắc chắn muốn Hủy giải đấu này không? Trạng thái sẽ chuyển thành Đã Hủy.') }}",
                centerVertical: true,
                buttons: {
                    confirm: { label: '{{ __("Có, Hủy giải") }}', className: 'btn-warning' },
                    cancel: { label: '{{ __("Giữ lại") }}', className: 'btn-dark' }
                },
                callback: function(result) {
                    if (result) form.submit();
                }
            });
        });
    });
</script>
@endsection
