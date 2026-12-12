@extends('layouts.mainlayout')

@section('og_image', asset('img/og/usersList.jpg'))

@section('aboveContent')
    @include('common.listRedesign')
    <div class="container-fluid game px-0 xq-list">
        <div class="container p-3">
            <div class="row">
                @include('layouts.partials.findMatch')
            </div>
            <div class="xq-hero">
                <h2 class="h1-responsivefooter"><i class="fad fa-users-crown"></i>{{ __('Thành viên') }}</h2>
            </div>
            <div class="card xq-card shadow-lg mb-4">
                <div class="card-body p-0">
                    <table id="danh-sach-ky-thu" class="table table-hover table-sm mb-0 dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th class="text-center" scope="col">{{ __('Xếp hạng') }}</th>
                                <th class="text-center" scope="col">{{ __('Kỳ thủ') }}</th>
                                <th class="text-center" scope="col">{{ __('Elo') }}</th>
                                <th class="text-center" scope="col">{{ __('Tỉ lệ thắng') }}</th>
                                <th class="text-center" scope="col">{{ __('Hành động') }}</th>
                                <th class="text-center" scope="col">{{ __('Thời điểm tham gia') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- DataTables will populate this natively utilizing the theme's text colors -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('belowContent')
    <script>
        $(document).ready(function () {
            console.log('List URL: ' + '{{ route('users' . ucfirst(app()->getLocale()) . '.list') }}');
            var table = $('#danh-sach-ky-thu').DataTable({
                processing: true,
                responsive: true,
                serverSide: true,
                ordering: true,
                searching: true,
                ajax: {
                    url: "{{ route('users' . ucfirst(app()->getLocale()) . '.list') }}"
                },
                deferRender: true,
                columnDefs: [
                    { responsivePriority: 1, targets: 1 },
                    { responsivePriority: 2, targets: 4 },
                    { responsivePriority: 3, targets: 2 },
                    { responsivePriority: 4, targets: 3 },
                    { responsivePriority: 5, targets: 0 },
                    { responsivePriority: 6, targets: 5 }
                ],
                columns: [
                    {
                        data: 'rank',
                        name: 'rank',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'name',
                        name: 'name',
                        orderable: true,
                        searchable: true,
                        className: 'text-left room-code'
                    },
                    {
                        data: 'elo',
                        name: 'elo',
                        orderable: true,
                        searchable: true,
                        className: 'text-center'
                    },
                    {
                        data: 'win_rate',
                        name: 'win_rate',
                        orderable: false,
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
                    'url': '{{ url('/') }}/js/TableUser{{ ucfirst(app()->getLocale()) }}.json',
                    processing: '{{ __("Đang tải") }} <span class="indicator"></span><span class="indicator"></span><span class="indicator"></span>'
                },
                'order': [[ 2, 'desc' ]],
                'drawCallback': function() {
                    $('.tooltip').remove();
                    $('[data-toggle="tooltip"]').tooltip(function() {
                        html : true
                    });
                    $('#danh-sach-ky-thu .stopPromotion').each(function(){
                        $(this).on('click auxclick', function(e){
                            e.preventDefault();
                            $('#AdSenseModal').attr('data-url', $(this).attr('href')).modal('show');
                            $('#adModalCloseBtn').attr('data-original-title', $('#AdSenseModal').attr('data-url'));
                            $('#adModalCloseBtn').tooltip();
                        });
                    });
                    $('.room-code, #danh-sach-ky-thu .btn').each(function(){
                        $(this).on('mouseenter mouseleave', function() {
                            if ($(this).find('i').hasClass('far')) {
                                $(this).find('i').removeClass('far').addClass('fas');
                            } else if ($(this).find('i').hasClass('fas')) {
                                $(this).find('i').removeClass('fas').addClass('far');
                            }
                        });
                    });
                }
            });
            $(window).on('resize', function () {
                table.columns.adjust();
            });
            setInterval( function () {
                table.ajax.reload( null, false );
            }, 60000 );
            $('.dataTables_length').addClass('bs-select');
        });

        @if (auth()->check())
        async function compete(guestId) {
            const maPhong = Array.from(crypto.getRandomValues(new Uint8Array(16)))
                .map(b => b.toString(16).padStart(2, '0'))
                .join('');

            try {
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

                if (roomName === null) return;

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

                window.location.href = '{{ url(__('/phong/')) }}' + '/' + maPhong;

            } catch (error) {
                console.error('An error occurred during compete execution:', error);
            }
        }
        @endif
    </script>
    <input type="hidden" name="piecesUrl" id="piecesUrl" value="{{ url('/') }}" >
    @include('layouts.partials.players')
    @include('layouts.partials.boards')
    @include('layouts.partials.playedBoards')
@endsection
