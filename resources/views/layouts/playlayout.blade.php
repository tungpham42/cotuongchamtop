<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    {{-- Play rooms load no AdSense and no ShareThis (flags read by common/deferredThirdParty). --}}
    @include('layouts.partials.head', ['showShareThis' => false])
</head>
<body class="{{ $bodyClass }}" data-layout="play">
    {{-- Play room: no site header, so the board gets the full viewport height and a wider stage. --}}
    <style>
        body[data-layout="play"] .xq-stage {
            --xq-header: 0px;
            --xq-breathing: 8px;
            --xq-board-max: 720px;
        }
        body[data-layout="play"] main > .container-fluid.game > .container {
            max-width: 1600px;
        }
    </style>
    @include('common.afterBody')
    @include('layouts.partials.analysisModal')
    @include('layouts.partials.flashMessages')

    <main>
        {{-- Language dropdown. Rooms dock it in their top bar (boardArea, away from the mute/fullscreen tools);
             every other play page gets the floating corner version. Pages hand it their per-locale paths as
             $arenaLangUrls (rooms do, see room_master); opt out with $showLangDropdown = false. --}}
        @if (empty($roomCode))
            @include('layouts.partials.game.langDropdown')
        @endif
        {{-- @include('common.xiangqiBanner') --}}
        <span id="checkmateText">{{ __('Chiếu!') }}</span>

        <div class="container-fluid game dashboard px-0" itemscope itemtype="http://schema.org/Game">
            <div class="container {{ isset($board) ? 'px-2 pb-0 pt-2' : 'p-2' }}">
                {{-- Empty, mutable elements only: the volume toggle targets <audio> tags.
                     Real playback happens through XiangqiSound (AudioContext). --}}
                <audio id="nuoc-co" style="display:none"></audio>
                <audio id="het-tran" style="display:none"></audio>
                @include('common.xiangqiSound')
                @include('layouts.partials.game.localizedRoomUrls')

                <div class="row">
                    <div class="col-12 text-center mb-2">
                        @yield('aboveBoard')
                    </div>
                </div>

                @include('layouts.partials.game.boardArea', ['variant' => 'play'])

                <div class="row">
                    <div class="col-12">
                        @include('layouts.partials.game.roomActions', ['skipJoinForTournament' => true, 'skipVolume' => true])

                        @yield('aboveContent')
                        <div class="row">
                            <input type="hidden" name="FEN" id="FEN">
                            <input type="hidden" name="piecesUrl" id="piecesUrl" value="{{ url('/') }}">
                            @include('common.themes')
                            @include('layouts.partials.scripts')
                            <div class="col-12">
                                @yield('belowContent')
                            </div>
                            @if (!isset($board))
                                @include('layouts.partials.game.boardScripts')
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    @include('layouts.partials.playFooter')
    {{-- @include('common.onlineCounter') --}}
    @include('layouts.partials.karmaToast')
</body>
</html>
