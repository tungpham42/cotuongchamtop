@extends('layouts.app')

@section('og_image', asset('img/og/giai-dau.jpg'))

@section('content')
@include('tournaments._theme')
<div class="container mt-4">
    <div class="row mb-4 align-items-center">
        <div class="col-md-8">
            <h2 class="xqt-heading">
                <i class="fad fa-trophy-alt"></i> {{ __('Danh sách Giải đấu') }}
            </h2>
            <p class="xqt-sub mb-0">{{ __('Tham gia các giải đấu để tranh tài và nâng cao thứ hạng của bạn.') }}</p>
        </div>
        @if(auth()->check())
        <div class="col-md-4 text-right">
            <a href="{{ localized_url('tournaments.create') }}" class="btn xqt-btn-gold pulse-gold">
                <i class="fad fa-plus-circle"></i> {{ __('Tạo Giải Đấu') }}
            </a>
        </div>
        @endif
    </div>

    @guest
    <div class="xqt-cta d-flex flex-column flex-lg-row justify-content-between align-items-center mb-4">
        <div class="mb-3 mb-lg-0">
            <h5 class="xqt-heading mb-1" style="font-size: 1.1rem;"><i class="fad fa-swords"></i> {{ __('Sẵn sàng thử thách bản thân?') }}</h5>
            <p class="xqt-text mb-0 mr-lg-3">{{ __('Tạo tài khoản miễn phí để Tạo giải đấu, ghi danh vào các giải đấu, cạnh tranh với cao thủ và khắc tên lên bảng vàng.') }}</p>
        </div>
        <a href="{{ localized_url('register') }}" class="btn xqt-btn-gold px-4 py-2 pulse-gold" style="white-space: nowrap;">
            <i class="fad fa-user-plus"></i> {{ __('Tạo tài khoản') }}
        </a>
    </div>
    @endguest

    @if (session('success'))
        <div class="xqt-alert xqt-alert-success mb-4">
            <i class="fad fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="xqt-alert xqt-alert-error mb-4">
            <i class="fad fa-exclamation-circle"></i> {{ session('error') }}
        </div>
    @endif

    <div class="row">
        @forelse($tournaments as $tournament)
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="xqt-panel xqt-card">
                    <a href="{{ localized_url('tournaments.show', ['slug' => $tournament->slug]) }}">
                        @if($tournament->cover_photo)
                            <img src="{{ asset('storage/' . $tournament->cover_photo) }}" class="xqt-cover" alt="{{ $tournament->name }}">
                        @else
                            <div class="xqt-cover">
                                <i class="fad fa-trophy-alt fa-4x"></i>
                            </div>
                        @endif
                    </a>

                    <div class="card-body p-3">
                        <a href="{{ localized_url('tournaments.show', ['slug' => $tournament->slug]) }}" class="text-decoration-none">
                            <h5 class="xqt-card-title mb-2">{{ $tournament->name }}</h5>
                        </a>
                        <div class="mb-3">
                            @if($tournament->status === 'open')
                                <span class="xqt-badge xqt-badge-open">{{ __('Mở đăng ký') }}</span>
                            @elseif($tournament->status === 'in_progress')
                                <span class="xqt-badge xqt-badge-live">{{ __('Đang diễn ra') }}</span>
                            @elseif($tournament->status === 'cancelled')
                                <span class="xqt-badge xqt-badge-cancelled">{{ __('Đã hủy') }}</span>
                            @else
                                <span class="xqt-badge xqt-badge-done">{{ __('Đã kết thúc') }}</span>
                            @endif
                        </div>

                        <p class="small xqt-text">{{ $tournament->description ?? __('Không có mô tả.') }}</p>

                        <ul class="xqt-meta mb-2">
                            <li><i class="fad fa-calendar-alt"></i> <strong>{{ __('Bắt đầu:') }}</strong> {{ \Carbon\Carbon::parse($tournament->start_date)->format('d/m/Y h:i A') }}</li>
                            <li><i class="fad fa-users"></i> <strong>{{ __('Kỳ thủ:') }}</strong> {{ $tournament->users_count }} / {{ $tournament->max_players }}</li>
                        </ul>
                    </div>

                    <div class="card-footer bg-transparent border-0 pt-0 pb-3 mt-auto">
                        <div class="d-flex justify-content-between">
                            <a href="{{ localized_url('tournaments.show', ['slug' => $tournament->slug]) }}" class="btn btn-sm w-100 mr-2 xqt-btn-ghost">
                                <i class="fad fa-eye"></i> {{ __('Chi tiết') }}
                            </a>
                            @php
                                $isJoined = auth()->check() ? $tournament->users->contains(auth()->id()) : false;
                                $isOpen = $tournament->status === 'open';
                                $isCancelled = $tournament->status === 'cancelled';
                                $isFull = $tournament->users_count >= $tournament->max_players;
                            @endphp

                            @if($isCancelled)
                                <button class="btn btn-sm w-100 ml-2 xqt-btn-muted" disabled>
                                    <i class="fad fa-ban"></i> {{ __('Bị hủy') }}
                                </button>
                            @elseif($isJoined)
                                <button class="btn btn-sm w-100 ml-2 xqt-btn-muted" disabled>
                                    <i class="fad fa-check-circle"></i> {{ __('Đã tham gia') }}
                                </button>
                            @elseif($isOpen && !$isFull)
                                @auth
                                    <form action="{{ localized_url('tournaments.join', ['slug' => $tournament->slug]) }}" method="POST" class="w-100 ml-2">
                                        @csrf
                                        <button type="submit" class="btn btn-sm w-100 xqt-btn-join pulse-red">
                                            <i class="fad fa-sign-in-alt"></i> {{ __('Tham gia') }}
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ localized_url('login') }}" class="btn btn-sm w-100 ml-2 xqt-btn-join pulse-red">
                                        <i class="fad fa-sign-in-alt"></i> {{ __('Đăng nhập để tham gia') }}
                                    </a>
                                @endauth
                            @elseif($isFull)
                                <button class="btn btn-sm w-100 ml-2 xqt-btn-muted" disabled>
                                    <i class="fad fa-users-slash"></i> {{ __('Đã đầy') }}
                                </button>
                            @elseif($tournament->status === 'in_progress')
                                <button class="btn btn-sm w-100 ml-2 xqt-btn-muted" disabled>
                                    <i class="fad fa-spinner fa-spin"></i> {{ __('Đang diễn ra') }}
                                </button>
                            @else
                                <button class="btn btn-sm w-100 ml-2 xqt-btn-muted" disabled>
                                    <i class="fad fa-check-circle"></i> {{ __('Kết thúc') }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="xqt-panel xqt-empty">
                    <i class="fad fa-box-open fa-3x mb-3"></i>
                    <h5 class="xqt-text">{{ __('Chưa có giải đấu nào.') }}</h5>
                </div>
            </div>
        @endforelse
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $tournaments->links() }}
    </div>
</div>
@endsection
