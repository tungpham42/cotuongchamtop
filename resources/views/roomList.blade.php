@extends('layouts.mainlayout')

@section('og_image', asset('img/og/lobby.jpg'))

@section('aboveContent')
    @include('layouts.partials.lobby.roomListStyles')
    <div class="container-fluid game px-0">
        <div class="container p-3 xq-lobby">
            <div class="row">
                @include('layouts.partials.findMatch')
            </div>
            <div class="xq-hero">
                <span class="xq-hero-piece xq-hero-piece--r" aria-hidden="true"></span>
                <div class="xq-hero-body">
                    <h2 class="xq-hero-title">{{ __("Sảnh chờ") }}</h2>
            <div class="dropdown xq-hero-actions">
                <button data-step="1" data-intro="{{ __('Ấn vào đây để tham gia thi đấu với các kỳ thủ khác') }}" class="btn btn-lg dropdown-toggle xq-cta" type="button" id="hostDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span data-toggle="tooltip" data-placement="top" title="{{ __("Đấu với bạn bè trong phòng") }}"><i class="fad fa-gamepad-alt"></i> {{ __("Chơi online") }}</span>
                </button>
                <div class="dropdown-menu dropdown-menu-right shadow-lg" aria-labelledby="hostDropdown" id="tao-phong" data-phong="{{ md5(time()) }}" data-url="{{ localized_url('room.host', ['code' => md5(time())]) }}">
                    @if (!auth()->check())
                        <a data-toggle="tooltip" data-placement="bottom" title="{{ __("Đăng nhập để tham gia thi đấu") }}" class="dropdown-item thi-dau" style="cursor: pointer !important;" href="{{ localized_url('login') }}"><i class="fas fa-sign-in text-dark"></i> {{ __("Đăng nhập") }}</a>
                    @else
                        <a id="create-room" data-toggle="tooltip" data-placement="bottom" title="{{ __("Thi đấu tính điểm và xếp hạng") }}" class="dropdown-item thi-dau" style="cursor: pointer !important;" href="javascript:createRoom();"><i class="fas fa-trophy-alt text-dark"></i> {{ __("Thi đấu") }}</a>
                    @endif
                    <a data-toggle="tooltip" data-placement="bottom" title="{{ __('Chơi cần mật khẩu') }}" id="tao-phong-private" class="dropdown-item" style="cursor: pointer !important;"><i class="fas fa-lock text-dark"></i> {{ __("Riêng tư") }}</a>
                </div>
                @include('common.tourBtn')
            </div>
                </div>
                <span class="xq-hero-piece xq-hero-piece--b" aria-hidden="true"></span>
            </div>
            {{--
                The lobby is split into three tables, each filled by RoomController@getRoomsData
                with its own ?scope= filter, and each switchable between the normal game and
                Cờ úp with ?variant=:
                  public  - casual rooms without a password
                  private - casual rooms protected by a password
                  auth    - ranked rooms created by a logged-in player
            --}}
            @php
                $roomTables = [
                    ['scope' => 'public',  'id' => 'danh-sach-phong-cong-khai', 'icon' => 'fa-globe',      'title' => __('Phòng công khai')],
                    ['scope' => 'private', 'id' => 'danh-sach-phong-rieng-tu',  'icon' => 'fa-lock',       'title' => __('Phòng riêng tư')],
                    ['scope' => 'auth',    'id' => 'danh-sach-phong-thi-dau',   'icon' => 'fa-trophy-alt', 'title' => __('Phòng thi đấu')],
                ];
            @endphp
            {{-- Jump straight to a list; the number is that list's current room count. --}}
            <nav class="xq-jump" aria-label="{{ __("Sảnh chờ") }}">
                @foreach ($roomTables as $roomTable)
                    <a class="xq-jump-link" href="#room-card-{{ $roomTable['scope'] }}">
                        <i class="fas {{ $roomTable['icon'] }}"></i>
                        <span class="xq-jump-label">{{ $roomTable['title'] }}</span>
                        <span class="xq-count" data-count-for="{{ $roomTable['id'] }}">&hellip;</span>
                    </a>
                @endforeach
            </nav>
            <div data-step="2" data-intro="{{ __("Danh sách tất cả các trận đấu") }}">
                @foreach ($roomTables as $roomTable)
                    <div class="card mb-4 room-list-card xq-panel--{{ $roomTable['scope'] }}" id="room-card-{{ $roomTable['scope'] }}">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                            <h3 class="xq-panel-title my-1 mr-2">
                                <span class="xq-emblem" aria-hidden="true"><i class="fas {{ $roomTable['icon'] }}"></i></span>
                                {{ $roomTable['title'] }}
                            </h3>
                            <div class="btn-group btn-group-sm my-1 room-variant-switch" role="group" aria-label="{{ $roomTable['title'] }}" data-table="#{{ $roomTable['id'] }}">
                                <button type="button" class="btn btn-warning active" data-variant="standard" aria-pressed="true"><i class="fas fa-chess-board"></i> {{ __('Cờ tướng') }}</button>
                                <button type="button" class="btn btn-outline-warning" data-variant="coup" aria-pressed="false"><i class="fas fa-question"></i> {{ __('Cờ úp') }}</button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <table id="{{ $roomTable['id'] }}" class="table table-sm mb-0 w-100 room-table" data-scope="{{ $roomTable['scope'] }}" data-variant="standard">
                                <thead>
                                    <tr>
                                        <th class="text-center" scope="col">{{ __("Tên phòng") }}</th>
                                        <th class="text-center" scope="col">{{ __("Tới lượt") }}</th>
                                        <th class="text-center" scope="col">{{ __("Kết quả") }}</th>
                                        <th class="text-center" scope="col">{{ __("Hành động") }}</th>
                                        <th class="text-center" scope="col">{{ __("Lần cuối chơi") }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- DataTables will populate this natively utilizing the theme's text colors -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@section('belowContent')
    <div class="modal fade" id="HoveredBoardModal" tabindex="-1" role="dialog" aria-label="HoveredBoard" aria-hidden="true" data-backdrop="static" data-keyboard="false" data-url="">
        <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 320px; margin: auto;">
            <div class="modal-content shadow-lg">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="far fa-eye"></i> {{ __("Xem trước \"") }}<span></span>"</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <div id="HoveredBoardBody"></div>
                </div>
            </div>
        </div>
    </div>
    <script>
        $(document).ready(function () {
            // Re-parent the modal to <body> so no ancestor stacking context can trap it below the backdrop
            $('#HoveredBoardModal').appendTo('body');
            console.log('List URL: ' + '{{ route(__('rooms_list_route')) }}');
            // ---------------------------------------------------------------------
            // Realtime refresh
            //
            // Three things can change a row without the visitor doing anything, and each
            // one ends up in reloadSoon():
            //   1. a Pusher `room.updated` event (a move, a finished game, a timeout);
            //   2. the server-reported moment the next running clock expires: every
            //      response carries `next_timeout_in`, so we reload right when a player's
            //      time is up, even if nobody in that room is connected any more;
            //   3. the tab becoming visible again (browsers throttle timers in background
            //      tabs, so a deadline may have passed unnoticed).
            // reloadSoon() coalesces bursts into a single round of requests, one per table.
            // ---------------------------------------------------------------------
            var reloadTimer = null;
            var deadlineTimer = null;
            var tables = [];

            function reloadSoon(delayMs) {
                if (reloadTimer !== null) return; // one is already queued
                reloadTimer = setTimeout(function () {
                    reloadTimer = null;
                    // Keep each table's current page, sort order and search term.
                    tables.forEach(function (t) { t.ajax.reload(null, false); });
                }, delayMs);
            }

            // The timeout sweep and `next_timeout_in` are global (they cover every room, not
            // just the rows of the table that asked), so whichever table answers last simply
            // re-arms the one shared deadline timer.
            function armDeadline(json) {
                clearTimeout(deadlineTimer);
                deadlineTimer = null;

                if (!json || json.next_timeout_in === null || json.next_timeout_in === undefined) return;

                // The delay is relative to "now", so client/server clock skew doesn't matter.
                // +750 ms lets the server's clock pass the deadline so the sweep sees the
                // room as expired; the 1 s floor stops a never-expiring edge case from
                // turning into a request loop.
                var delay = Math.max(1000, Math.ceil(Number(json.next_timeout_in) * 1000) + 750);
                deadlineTimer = setTimeout(function () { reloadSoon(0); }, delay);
            }

            function initRoomTable($table) {
                var tableId = $table.attr('id');

                // Bound before the table is created so the very first response arms the timer.
                $table.on('xhr.dt', function (e, settings, json) {
                    armDeadline(json);
                    if (json && json.recordsTotal !== undefined) {
                        $('.xq-count[data-count-for="' + tableId + '"]').text(json.recordsTotal);
                    }
                });

                return $table.DataTable({
                    processing: true,
                    autoWidth: false, // narrow screens restack rows as cards, see roomListStyles
                    serverSide: true,
                    ordering: true,
                    searching: true,
                    ajax: {
                        url: "{{ route(__('rooms_list_route')) }}",
                        // Read on every request, so the variant switch only has to reload.
                        data: function (d) {
                            d.scope = $table.attr('data-scope');
                            d.variant = $table.attr('data-variant');
                        }
                    },
                    deferRender: true,
                    columns: [
                        {
                            data: 'code',
                            name: 'code',
                            orderable: true,
                            searchable: true,
                            className: 'text-center room-code'
                        },
                        {
                            data: 'turn',
                            name: 'turn',
                            orderable: false,
                            searchable: false,
                            className: 'text-center'
                        },
                        {
                            data: 'result',
                            name: 'result',
                            orderable: true,
                            searchable: false,
                            className: 'text-center'
                        },
                        {
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false,
                            className: 'text-center room-action'
                        },
                        {
                            data: 'time',
                            name: 'time',
                            orderable: true,
                            searchable: true,
                            className: 'text-right room-time'
                        }
                    ],
                    'language': {
                        'url': '{{ url('/') }}{{ __('table_lang_url') }}',
                        processing: '{{ __("Đang tải") }} <span class="indicator"></span><span class="indicator"></span><span class="indicator"></span>'
                    },
                    'createdRow': function(row, data, dataIndex) {
                        var selectedFen = $(row).find('td.room-code > a').attr('data-fen');
                        var selectedName = $(row).find('td.room-code .xq-room-name').text();
                        $(row).attr('data-fen', selectedFen);
                        $(row).attr('data-name', selectedName);
                    },
                    'order': [[ 4, 'desc' ]],
                    'drawCallback': function() {
                        $('.tooltip').remove();
                        $table.find('[data-toggle="tooltip"]').tooltip(function() {
                            html : true
                        });
                        $table.find('.stopPromotion').off('click auxclick').on('click auxclick', function(e){
                            e.preventDefault();
                            $('#AdSenseModal').attr('data-url', $(this).attr('href')).modal('show');
                            $('#adModalCloseBtn').attr('data-original-title', $('#AdSenseModal').attr('data-url'));
                            $('#adModalCloseBtn').tooltip();
                        });
                        $table.children('tbody').children('tr').each(function(index){
                            var fenCode = $(this).attr('data-fen');
                            var roomName = $(this).attr('data-name');
                            var coupHidden = $(this).find('td.room-code > a').attr('data-coup');
                            $(this).children('td.room-action').find('.previewBtn').off('click').on('click', function(){
                                $('#HoveredBoardModal').off('shown.bs.modal').one('shown.bs.modal', function() {
                                    var container = $('#HoveredBoardBody');
                                    container.empty();
                                    var boardId = 'hoveredBoardId_' + tableId + '_' + index;
                                    var boardDiv = $('<div class="innerBoard">').attr('id', boardId);
                                    if (coupHidden !== undefined) boardDiv.attr('data-coup-hidden', coupHidden);
                                    container.html(boardDiv);
                                    let boardConfig = {
                                        position: fenCode
                                    };
                                    if (fenCode.includes(' r ')) {
                                        boardConfig.orientation = 'red';
                                    } else if (fenCode.includes(' b ')) {
                                        boardConfig.orientation = 'black';
                                    }
                                    var hoveredBoardDiv = Xiangqiboard(boardId, boardConfig);
                                    $('#HoveredBoardModal .modal-title > span').text(roomName);
                                });
                                $('#HoveredBoardModal').modal('show');
                            });
                        });
                        $table.find('.watch-btn').off('mouseenter mouseleave').on('mouseenter mouseleave', function() {
                            if ($(this).find('i').hasClass('fa-lock')) {
                                $(this).find('i').removeClass('fa-lock').addClass('fa-unlock');
                            } else if ($(this).find('i').hasClass('fa-unlock')) {
                                $(this).find('i').removeClass('fa-unlock').addClass('fa-lock');
                            }
                            if ($(this).hasClass('btn-light')) {
                                $(this).removeClass('btn-light').addClass('btn-warning');
                            } else if ($(this).hasClass('btn-warning')) {
                                $(this).removeClass('btn-warning').addClass('btn-light');
                            }
                            if ($(this).hasClass('text-light')) {
                                $(this).removeClass('text-light').addClass('text-warning');
                            } else if ($(this).hasClass('text-warning')) {
                                $(this).removeClass('text-warning').addClass('text-light');
                            }
                        });
                        // Scoped to this table and .off() first: with three tables, a global
                        // selector here would re-bind the other tables' rows on every redraw and
                        // one hover would flip their icons several times.
                        $table.find('td.room-code, .btn').off('mouseenter.roomIcon mouseleave.roomIcon').on('mouseenter.roomIcon mouseleave.roomIcon', function() {
                            if ($(this).find('i').hasClass('far')) {
                                $(this).find('i').removeClass('far').addClass('fas');
                            } else if ($(this).find('i').hasClass('fas')) {
                                $(this).find('i').removeClass('fas').addClass('far');
                            }
                        });
                    }
                });
            }

            $('.room-table').each(function () {
                tables.push(initRoomTable($(this)));
            });

            // Cờ tướng / Cờ úp switch above each table.
            $('.room-variant-switch').on('click', 'button[data-variant]', function () {
                var $btn = $(this);
                if ($btn.hasClass('active')) return;

                var $switch = $btn.closest('.room-variant-switch');
                $switch.find('button[data-variant]')
                    .removeClass('btn-warning active').addClass('btn-outline-warning').attr('aria-pressed', 'false');
                $btn.removeClass('btn-outline-warning').addClass('btn-warning active').attr('aria-pressed', 'true');

                var $table = $($switch.attr('data-table'));
                $table.attr('data-variant', $btn.attr('data-variant'));
                // A different list: go back to page 1 but keep the sort order and search term.
                $table.DataTable().ajax.reload();
            });

            if (typeof window.Echo !== 'undefined') {
                window.Echo.channel('lobby')
                    .listen('.room.updated', function (e) {
                        // Silently reload the table data without resetting pagination/sorting
                        reloadSoon(300);
                    });
            } else {
                console.warn('Laravel Echo is not loaded. Falling back to polling.');
                // Fallback just in case WebSockets fail or aren't configured on the client
                setInterval(function () { reloadSoon(0); }, 15000);
            }

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) reloadSoon(0);
            });

            $('.dataTables_length').addClass('bs-select');
        });

        @if (auth()->check())
        async function createRoom() {
            const maPhong = generateRoomCode();

            try {
                // Step 1: Check if the room code already exists
                const checkRes = await $.ajax({
                    type: "POST",
                    url: '{{ route('hasRoomcode') }}',
                    data: { 'ma-phong': maPhong },
                    dataType: 'json'
                });

                if (checkRes && checkRes.exists) {
                    await bootboxAlertAsync({
                        message: "{{ __('Mã phòng bị trùng, vui lòng thử lại.') }}",
                        size: 'small',
                        centerVertical: true,
                        closeButton: false,
                        buttons: { ok: { className: 'btn-danger pulse-red', label: 'Oki' } }
                    });
                    setTimeout(() => location.reload(), 500);
                    return;
                }

                // Step 2: Prompt user for the room name
                const roomName = await bootboxPromptAsync({
                    title: "{{ __('Mời đặt tên cho Phòng thi đấu:') }}",
                    locale: '{{ __("vi") }}',
                    centerVertical: true,
                    closeButton: false,
                    maxlength: 32,
                    buttons: {
                        confirm: {
                            label: '<i class="fas fa-check"></i> {{ __("Đặt tên") }}',
                            className: 'btn-danger pulse-red'
                        }
                    }
                });

                // User canceled the prompt
                if (roomName === null) return;

                // Validation check for empty name
                if (!roomName.trim()) {
                    await bootboxAlertAsync({
                        message: "{{ __('Vui lòng đặt tên cho phòng!') }}",
                        size: 'small',
                        locale: '{{ __("vi") }}',
                        centerVertical: true,
                        closeButton: false,
                        buttons: { ok: { className: 'btn-danger pulse-red' } }
                    });
                    $('#create-room').trigger('click');
                    return;
                }

                // Step 3: Call API to create the room
                await $.ajax({
                    type: "POST",
                    url: '{{ url('/api/createRoom') }}',
                    data: {
                        'ma-phong': maPhong,
                        'ten-phong': roomName.trim(),
                        'FEN': '{{ config('xiangqi.initial_fen') }}',
                        'is_hidden_pieces': window.xqHiddenPieces?.() ?? 0,
                        'pass': '',
                        'host_id': '{{ auth()->id() }}'
                    },
                    dataType: 'json'
                });

                // Step 4: Show success alert and redirect
                await bootboxAlertAsync({
                    message: "{{ __('Bạn đã tạo phòng thành công.') }}",
                    size: 'small',
                    centerVertical: true,
                    closeButton: false,
                    buttons: { ok: { className: 'btn-danger pulse-red', label: 'Oki' } }
                });

                window.location.href = '{{ url(__('/phong/')) }}/' + maPhong;

            } catch (error) {
                console.error('An error occurred while creating the room:', error);
            }
        }

        async function joinMatch(roomCode) {
            const currentUserId = Number('{{ auth()->id() }}');
            const hostUrl = '{{ url(__('/phong/')) }}/' + roomCode;
            const guestUrl = '{{ url(__('/phong/')) }}/' + roomCode + '{{ __('/khach') }}';

            try {
                // Step 1: Fetch existing host and guest IDs for the room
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

                // Step 2: Evaluate the logic based on the user's role
                if (hostId === currentUserId) {
                    alertMessage = "{{ __('Mời bạn vào lại phòng của mình!') }}";
                    targetUrl = hostUrl;
                } else if (guestId === currentUserId) {
                    alertMessage = "{{ __('Mời bạn quay lại phòng!') }}";
                    targetUrl = guestUrl;
                } else {
                    // New user joining as the guest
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

                // Step 3: Trigger the unified Bootbox alert and navigate
                await bootboxAlertAsync({
                    message: alertMessage,
                    size: 'small',
                    centerVertical: true,
                    closeButton: false,
                    buttons: {
                        ok: {
                            className: 'btn-danger pulse-red',
                            label: 'Oki'
                        }
                    }
                });

                window.location.href = targetUrl;

            } catch (error) {
                console.error('An error occurred while attempting to join the match:', error);
            }
        }
        @endif
    </script>
    <input type="hidden" name="piecesUrl" id="piecesUrl" value="{{ url('/') }}" >
    @include('layouts.partials.coup.previews')
    @include('layouts.partials.commentsPanel', ['location' => 'room.list'])
    @include('layouts.partials.players')
    @include('layouts.partials.boards')
    @include('layouts.partials.playedBoards')
@endsection
