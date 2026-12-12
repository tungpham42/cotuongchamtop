@extends('layouts.app')


@php
    $avatarDir = public_path('players');
    $avatarPath = $avatarDir . '/' . md5($player->email) . '.jpg';

    // If custom profile picture exists, use it. Otherwise, cache the Gravatar.
    $ogImage = $player->profile_picture ? asset('storage/' . $player->profile_picture) : url('/players/' . md5($player->email) . '.jpg');

    if (!$player->profile_picture && !file_exists($avatarPath)) {
        if (!is_dir($avatarDir)) {
            mkdir($avatarDir, 0755, true);
        }
        Avatar::create($player->name)->setDimension(200)->setFontSize(100)->save($avatarPath, 100);
    }
@endphp

@section('og_image', $ogImage)

@section('og_image_width', '200')
@section('og_image_height', '200')

@section('content')
@php
    // Same semantics as before: "own profile" view unless reached through the public /ky-thu/ URL.
    $isOwnProfile = $player->id == auth()->id() && !str_contains(url()->current(), url('/ky-thu').'/');

    // Each renderStat() call refreshes points, so call once per stat and reuse the numbers.
    $statWin = $userPresenter->renderStat($player->id, 'win');
    $statDraw = $userPresenter->renderStat($player->id, 'draw');
    $statLose = $userPresenter->renderStat($player->id, 'lose');
    $statTotal = $userPresenter->renderStat($player->id, 'total');

    $wldSum = max(1, $statWin + $statDraw + $statLose);
    $wldWin = round($statWin / $wldSum * 100, 2);
    $wldDraw = round($statDraw / $wldSum * 100, 2);
    $wldLose = round($statLose / $wldSum * 100, 2);

    $lblWin = rtrim(__("Số trận thắng:"), ":： ");
    $lblDraw = rtrim(__("Số trận hòa:"), ":： ");
    $lblLose = rtrim(__("Số trận thua:"), ":： ");
    $lblTotal = rtrim(__("Tổng số trận đã đấu xong:"), ":： ");
    $wldLabel = $lblWin . ' ' . $statWin . ' · ' . $lblDraw . ' ' . $statDraw . ' · ' . $lblLose . ' ' . $statLose;
@endphp
<div class="container dashboard">
    <div class="row justify-content-center">
        <div class="col-md-12">

            @if (auth()->check() && auth()->id() != $player->id)
                <div class="mt-3 mb-3">@include('layouts.partials.coup.toggle')</div>
            @endif

            <!-- Arena hero: identity, Elo medallion, quick facts, primary action -->
            <section class="xq-hero">
                <div class="xq-hero__main">
                    <div class="xq-hero__avatar">
                        <img src="{{ $player->getAvatarUrl(240, 120) }}" alt="{{ $player->name }}" />
                        <span class="xq-hero__status">{!! $userPresenter->renderOnlineStatusIndicator($player->id) !!}</span>
                    </div>

                    <div class="xq-hero__id">
                        <span class="xq-eyebrow">
                            @if ($isOwnProfile)
                                <i class="fas fa-user-circle"></i> {{ __("Hồ sơ của tôi") }}
                            @else
                                <i class="fas fa-user"></i> {{ __("Hồ sơ kỳ thủ") }}
                            @endif
                        </span>
                        <h2 class="xq-hero__name">{{ $player->name }}</h2>
                    </div>

                    <div class="xq-elo" data-step="2" data-intro="Elo">
                        <span class="xq-elo__label">Elo</span>
                        <span id="elo" class="xq-elo__value">{!! $userPresenter->renderElo($player->id) !!}</span>
                    </div>

                    <div class="xq-hero__cta">
                        @include('layouts.partials.app.tourBtn')
                        @if (auth()->check())
                            @if (auth()->id() != $player->id)
                                <a class="btn btn-danger btn-lg text-light pulse-red" href="javascript:compete({{ $player->id }});"><i class="far fa-mouse"></i> {{ __("Thách đấu") }}</a>
                            @endif
                        @else
                            <a class="btn btn-danger btn-lg text-light pulse-red" href="{{ localized_url('login') }}"><i class="far fa-sign-in"></i> {{ __("Thách đấu") }}</a>
                        @endif
                    </div>
                </div>

                <div class="xq-facts">
                    <div class="xq-fact">
                        <span class="xq-fact__k">{{ rtrim(__("Thứ hạng:"), ":： ") }}</span>
                        <span class="xq-fact__v"><i class="fas fa-trophy" style="color:#ffc861"></i> {!! $userPresenter->renderPlayerRank($player->id) !!}</span>
                    </div>
                    <div class="xq-fact xq-fact--karma">
                        <span class="xq-fact__k">{{ rtrim(__("Karma:"), ":： ") }}</span>
                        <span class="xq-fact__v"><span id="karma"><i class="fas fa-gem"></i> {{ $player->karma ?? 0 }}</span> {!! $userPresenter->renderGemsDecoration($player->id) !!}</span>
                    </div>
                    @if ($isOwnProfile)
                    <div class="xq-fact">
                        <span class="xq-fact__k">{{ rtrim(__("Email:"), ":： ") }}</span>
                        <span class="xq-fact__v">{!! $userPresenter->renderPlayerEmail($player->id) !!}</span>
                    </div>
                    @endif
                    <div class="xq-fact">
                        <span class="xq-fact__k">{{ rtrim(__("Ngày giờ gia nhập:"), ":： ") }}</span>
                        <span class="xq-fact__v">{{ $player->created_at }}</span>
                    </div>
                    <div class="xq-fact">
                        <span class="xq-fact__k">{{ rtrim(__("Lần trực tuyến gần nhất:"), ":： ") }}</span>
                        <span class="xq-fact__v">{{ $player->last_seen_at }}</span>
                    </div>
                </div>
            </section>

            <!-- Record: four tiles plus a proportional win / draw / lose bar -->
            <div class="xq-stats">
                <div class="xq-tile xq-tile--win">
                    <span class="xq-tile__icon"><i class="fas fa-crown"></i></span>
                    <span id="winPoints" class="xq-tile__num">{{ $statWin }}</span>
                    <span class="xq-tile__label">{{ $lblWin }}</span>
                </div>
                <div class="xq-tile xq-tile--draw">
                    <span class="xq-tile__icon"><i class="fas fa-handshake"></i></span>
                    <span id="drawPoints" class="xq-tile__num">{{ $statDraw }}</span>
                    <span class="xq-tile__label">{{ $lblDraw }}</span>
                </div>
                <div class="xq-tile xq-tile--lose">
                    <span class="xq-tile__icon"><i class="fas fa-flag"></i></span>
                    <span id="losePoints" class="xq-tile__num">{{ $statLose }}</span>
                    <span class="xq-tile__label">{{ $lblLose }}</span>
                </div>
                <div class="xq-tile">
                    <span class="xq-tile__icon"><i class="fas fa-chess-board"></i></span>
                    <span id="totalPoints" class="xq-tile__num">{{ $statTotal }}</span>
                    <span class="xq-tile__label">{{ $lblTotal }}</span>
                </div>
            </div>
            <div class="xq-wld" role="img" aria-label="{{ $wldLabel }}" title="{{ $wldLabel }}">
                <span class="xq-wld__win" style="width: {{ $wldWin }}%"></span>
                <span class="xq-wld__draw" style="width: {{ $wldDraw }}%"></span>
                <span class="xq-wld__lose" style="width: {{ $wldLose }}%"></span>
            </div>

            @if (auth()->check() && $player->id === auth()->id())
            <div id="standard-plan" class="xq-plan">
                <div class="text-left">
                    <strong><i class="fas fa-crown"></i> {{ __("Gói hiện tại:") }}</strong>
                    @if (auth()->user()->isStandard())
                        {{ __("Standard (đã ẩn quảng cáo)") }}
                        @if (auth()->user()->subscription_started_at)
                            <small>({{ __("kích hoạt") }} {{ auth()->user()->subscription_started_at->format('d/m/Y H:i') }})</small>
                        @endif
                    @else
                        {{ __("Miễn phí (đang hiển thị quảng cáo)") }}
                        @php $latestPayment = auth()->user()->payosPayments()->latest()->first(); @endphp
                        @if ($latestPayment && $latestPayment->status !== 'paid')
                            <br><small>{{ __("Giao dịch gần nhất:") }} {{ $latestPayment->status }} - mã {{ $latestPayment->order_code }}</small>
                        @endif
                    @endif
                </div>
                @if (!auth()->user()->isStandard())
                <a href="{{ localized_url('app.vip') ?? '/vip' }}" class="btn btn-warning font-weight-bold text-dark shadow pulse-gold" style="border-radius: 999px;">
                    <i class="fas fa-crown"></i>
                    {{ __("Nâng cấp VIP (Chỉ từ 19k)") }}
                </a>
                @else
                <span class="badge badge-success p-2" style="background: linear-gradient(to bottom, #d4af37, #b89020); color: #0b0c10;">Ads Free</span>
                @endif
            </div>
            @endif

            @if ($isOwnProfile)
            <div class="xq-actions mb-4">
                <a href="{{ localized_url('app.name') }}" class="btn btn-dark showPromotion"><i class="fad fa-user-edit"></i> {{ __("Đổi tên") }}</a>
                <a href="{{ localized_url('app.password') }}" class="btn btn-dark showPromotion"><i class="fad fa-lock-alt"></i> {{ __("Đổi mật khẩu") }}</a>
                <a href="{{ localized_url('app.ui') }}" class="btn btn-dark showPromotion"><i class="fad fa-palette"></i> {{ __("Đổi giao diện") }}</a>

                <!-- Upload Image Form -->
                <form action="{{ localized_url('profile.picture.upload') }}" method="POST" enctype="multipart/form-data" class="d-inline-block">
                    @csrf
                    <label class="btn btn-dark showPromotion mb-0" style="cursor: pointer;">
                        <i class="fad fa-upload"></i> {{ __("Đổi ảnh đại diện") }}
                        <input type="file" name="profile_picture" class="d-none" onchange="this.form.submit()" accept="image/png, image/jpeg, image/gif">
                    </label>
                </form>

                <!-- Remove Image Form -->
                @if(auth()->user()->profile_picture)
                <form action="{{ localized_url('profile.picture.remove') }}" method="POST" class="d-inline-block">
                    @csrf
                    <button type="submit" class="btn btn-dark showPromotion"><i class="fad fa-trash"></i> {{ __("Xóa ảnh") }}</button>
                </form>
                @endif
            </div>
            @endif

            @if (auth()->check())
            <script>
            async function compete(guestId) {
                // Dynamically generate a unique room code per call (32-character hex)
                const maPhong = Array.from(crypto.getRandomValues(new Uint8Array(16)))
                    .map(b => b.toString(16).padStart(2, '0'))
                    .join('');

                try {
                    // 1. Check room code availability
                    const checkRes = await $.ajax({
                        type: "POST",
                        url: '{{ url('/api/hasRoomcode') }}',
                        data: { 'ma-phong': maPhong },
                        dataType: 'json'
                    });

                    if (checkRes.exists) {
                        await bootboxAlertAsync({
                            message: "{{ __('Mã phòng bị trùng, vui lòng thử lại.') }}",
                            size: 'small',
                            centerVertical: true,
                            closeButton: false,
                            buttons: { ok: { className: 'btn-danger', label: '{{ __('Oki') }}' } }
                        });
                        setTimeout(() => location.reload(), 500);
                        return;
                    }

                    // 2. Prompt user for room name
                    const roomName = await bootboxPromptAsync({
                        title: "{{ __('Mời đặt tên cho Phòng thi đấu:') }}",
                        locale: '{{ __("vi") }}',
                        centerVertical: true,
                        closeButton: false,
                        maxlength: 32,
                        buttons: {
                            confirm: { label: '<i class="fas fa-check"></i> {{ __("Đặt tên") }}', className: 'btn-danger' },
                            cancel: { className: 'btn-dark' }
                        }
                    });

                    // User cancelled the prompt
                    if (roomName === null) return;

                    // Validation check
                    if (!roomName.trim()) {
                        await bootboxAlertAsync({
                            message: "{{ __('Vui lòng đặt tên cho phòng!') }}",
                            size: 'small',
                            locale: '{{ __("vi") }}',
                            centerVertical: true,
                            closeButton: false,
                            buttons: { ok: { className: 'btn-danger' } }
                        });
                        $('#create-room').trigger('click');
                        return;
                    }

                    // 3. Create the room
                    await $.ajax({
                        type: "POST",
                        url: '{{ url('/api/compete') }}',
                        data: {
                            'ma-phong': maPhong,
                            'ten-phong': roomName.trim(),
                            'FEN': '{{ config('xiangqi.initial_fen') }}',
                            'is_hidden_pieces': window.xqHiddenPieces?.() ?? 0,
                            'pass': '',
                            'host_id': '{{ auth()->id() }}',
                            'guest_id': guestId
                        },
                        dataType: 'text'
                    });

                    await bootboxAlertAsync({
                        message: "{{ __('Bạn đã tạo phòng thành công.') }}",
                        size: 'small',
                        centerVertical: true,
                        closeButton: false,
                        buttons: { ok: { className: 'btn-danger', label: '{{ __('Oki') }}' } }
                    });

                    // 4. Send email notification
                    const mailData = await $.ajax({
                        type: "POST",
                        url: '{{ url('/api/competeMail') }}',
                        data: {
                            'ma-phong': maPhong,
                            'ten-phong': roomName.trim(),
                            'host_id': '{{ auth()->id() }}',
                            'guest_id': guestId,
                            'lang': '{{ app()->getLocale() }}'
                        },
                        dataType: 'json'
                    });

                    await bootboxAlertAsync({
                        message: mailData.message,
                        size: 'small',
                        centerVertical: true,
                        closeButton: false,
                        buttons: { ok: { className: 'btn-danger', label: '{{ __('Oki') }}' } }
                    });

                    // 5. Redirect to the newly created room
                    window.location.href = '{{ url(__('/phong/')) }}' + '/' + maPhong;

                } catch (error) {
                    console.error('An error occurred during compete execution:', error);
                }
            }

            async function joinMatch(roomCode) {
                const currentUserId = Number('{{ auth()->id() }}');
                const hostUrl = '{{ url(__('/phong/')) }}/' + roomCode;
                const guestUrl = '{{ url(__('/phong/')) }}/' + roomCode + '{{ __('/khach') }}';

                try {
                    // 1. Fetch host and guest IDs for the room
                    const data = await $.ajax({
                        type: "POST",
                        url: '{{ url('/api/getRoomIds') }}',
                        data: { 'ma-phong': roomCode },
                        dataType: 'json'
                    });

                    const hostId = data?.host_id ? Number(data.host_id) : null;
                    const guestId = data?.guest_id ? Number(data.guest_id) : null;

                    let alertMessage = '';
                    let targetUrl = '';

                    // 2. Determine action based on current user role
                    if (hostId === currentUserId) {
                        alertMessage = "{{ __('Mời bạn vào lại phòng của mình!') }}";
                        targetUrl = hostUrl;
                    } else if (guestId === currentUserId) {
                        alertMessage = "{{ __('Mời bạn quay lại phòng!') }}";
                        targetUrl = guestUrl;
                    } else {
                        // New user joining as guest
                        await $.ajax({
                            type: "POST",
                            url: '{{ url('/api/joinRoom') }}',
                            data: {
                                'ma-phong': roomCode,
                                'guest_id': currentUserId
                            },
                            dataType: 'text'
                        });

                        alertMessage = "{{ __('Hãy chuẩn bị vào phòng!') }}";
                        targetUrl = guestUrl;
                    }

                    // 3. Show message and redirect upon user confirmation
                    await bootboxAlertAsync(alertMessage);
                    window.location.href = targetUrl;

                } catch (error) {
                    console.error('Failed to join match:', error);
                }
            }
            </script>
            @endif

            <!-- Match history: same Royal Glassmorphism card as ranking.blade.php -->
            {{-- Keep the card (and its tabs) when only the other tab has matches --}}
            @if ($playerRooms->total() > 0 || \App\Models\Room::forPlayer($player->id)->exists())
            <div data-step="1" data-intro="{{ __("Danh sách các trận đấu của kỳ thủ") }} '{{ $player->name }}'" class="card shadow-lg mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="fas fa-list-ul text-gold"></i> {{ __("Kết quả thi đấu") }}</h4>
                    <span class="badge badge-status" style="background: linear-gradient(to bottom, #d4af37, #b89020); color: #0b0c10; box-shadow: 0 0 5px rgba(212, 175, 55, 0.6);"><i class="fas fa-chess-board"></i> {{ $playerRooms->total() }}</span>
                </div>
                <div class="card-body p-0">
                    @include('layouts.partials.app.variantTabs')
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0" id="results-table">
                            <thead>
                                <tr>
                                    <th class="text-center" scope="col">{{ __("Tên phòng") }}</th>
                                    <th class="text-center" scope="col">{{ __("Chủ phòng") }}</th>
                                    <th class="text-center" scope="col">{{ __("Khách") }}</th>
                                    <th class="text-center" scope="col">{{ __("Tới lượt") }}</th>
                                    <th class="text-center" scope="col">{{ __("Kết quả") }}</th>
                                    <th class="text-center" scope="col">{{ __("Thi đấu") }}</th>
                                    <th class="text-center" scope="col">{{ __("Lần cuối chơi") }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($playerRooms as $room)
                                <tr data-code="{{ $room->code }}" data-fen="{{ $room->fen }}">
                                    <td class="text-center room-code">
                                        <span><a class="animate text-gold" href="{{ room_url('room.watch', $room) }}">{{ ((isset($room->name) && $room->name != '') ? $room->name: $room->code) }}</a></span>
                                    </td>
                                    <td class="text-left name host-name">{!! $userPresenter->renderPlayerName($room->host_id) !!}</td>
                                    <td class="text-left name guest-name">{!! $userPresenter->renderPlayerName($room->guest_id) !!}</td>
                                    <td class="text-center">
                                        @if (str_contains($room->fen, ' r '))
                                        <span class="badge badge-status" style="background: linear-gradient(to bottom, #c0392b, #8e1f14); color: #fff;"><i class="fas fa-chess-knight"></i> {{ __("Đỏ") }}</span>
                                        @elseif (str_contains($room->fen, ' b '))
                                        <span class="badge badge-status" style="background: linear-gradient(to bottom, #2b2d36, #0b0c10); color: #d4af37; border: 1px solid rgba(212, 175, 55, 0.4);"><i class="fas fa-chess-knight"></i> {{ __("Đen") }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($room->result == '1')
                                            <span class="badge badge-status" style="background: linear-gradient(to bottom, #d4af37, #b89020); color: #0b0c10; box-shadow: 0 0 5px rgba(212, 175, 55, 0.6);"><i class="fas fa-crown"></i> {{ __("Chủ phòng thắng") }}</span>
                                        @elseif ($room->result == '0')
                                            <span class="badge badge-status" style="background: rgba(212, 175, 55, 0.12); color: #d4af37; border: 1px solid rgba(212, 175, 55, 0.5);"><i class="fas fa-handshake"></i> {{ __("Hòa") }}</span>
                                        @elseif ($room->result == '-1')
                                            <span class="badge badge-status" style="background: linear-gradient(to bottom, #d4af37, #b89020); color: #0b0c10; box-shadow: 0 0 5px rgba(212, 175, 55, 0.6);"><i class="fas fa-crown"></i> {{ __("Khách thắng") }}</span>
                                        @else
                                            <span class="badge badge-status text-muted" style="background: transparent; border: 1px dashed rgba(212, 175, 55, 0.35);"><i class="fas fa-hourglass-half"></i> {{ __("Chưa có kết quả") }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if (!isset($room->result))
                                            @if (auth()->check())
                                                @if (isset($room->guest_id))
                                                <a class="btn btn-sm btn-dark" href="javascript:joinMatch('{{ $room->code }}')"><i class="fad fa-mouse"></i> {{ __("Chơi") }}</a>
                                                @else
                                                <a class="btn btn-sm btn-danger pulse-red" href="javascript:joinMatch('{{ $room->code }}')"><i class="fad fa-mouse"></i> {{ __("Chơi") }}</a>
                                                @endif
                                            @else
                                                @if (isset($room->guest_id))
                                                <a class="btn btn-sm btn-dark showPromotion" href="{{ localized_url('login') }}"><i class="fad fa-sign-in"></i> {{ __("Đăng nhập") }}</a>
                                                @else
                                                <a class="btn btn-sm btn-danger pulse-red showPromotion" href="{{ localized_url('login') }}"><i class="fad fa-sign-in"></i> {{ __("Đăng nhập") }}</a>
                                                @endif
                                            @endif
                                        @else
                                            <span class="badge badge-status" style="background: transparent; color: #d4af37; border: 1px solid rgba(212, 175, 55, 0.5);"><i class="fas fa-flag-checkered"></i> {{ __("Đã xong") }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center room-time">{{ $room->modified_at }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($playerRooms->hasPages())
                <div class="card-footer d-flex justify-content-center pt-3 pb-1 border-top" style="border-color: rgba(212, 175, 55, 0.2) !important;">
                    {{ $playerRooms->links('vendor.pagination.match') }}
                </div>
                @endif
            </div>
            @endif

        </div>
    </div>
</div>
@endsection
