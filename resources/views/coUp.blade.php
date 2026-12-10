@extends('layouts.gamelayout')

{{--
    Cờ úp (揭棋 / Jieqi) — "mysterious" xiangqi.
    Every piece except the generals starts face-down, shuffled; a face-down piece moves like the
    piece that normally starts on its square and turns over on its first move.
    Rules engine, bot and board mask: public/js/coup.js
--}}

@section('og_image', asset('img/human.jpg'))

@section('aboveBoard')
    <h5 class="text-center my-1 coup-title">{{ __('Cờ úp') }}</h5>
    <p class="coup-lede text-center mx-auto mb-1">{{ __('Mọi quân trừ Tướng đều úp và xáo ngẫu nhiên. Đi quân nào, lật quân đó.') }}</p>
    <p class="w-100 text-center m-0">
        <span class="rounded p-0 d-block" id="game-status" aria-live="polite"></span>
        <small class="d-block coup-reveal-note" id="coup-reveal-note" aria-live="polite"></small>
    </p>
@endsection

@section('rightSide')
    <div class="coup-panel mx-auto">
        <div class="coup-modes btn-group btn-group-toggle w-100 mb-3" role="group" aria-label="{{ __('Cờ úp') }}">
            <button type="button" class="btn btn-outline-dark" id="coup-mode-bot" data-mode="bot">
                <i class="fad fa-desktop"></i> {{ __('Đấu với máy') }}
            </button>
            <button type="button" class="btn btn-outline-dark" id="coup-mode-pvp" data-mode="pvp">
                <i class="fad fa-user-friends"></i> {{ __('Hai người') }}
            </button>
        </div>

        <div class="coup-ledger">
            @foreach (['b' => __('Đen'), 'r' => __('Đỏ')] as $side => $sideName)
                <section class="coup-side coup-side-{{ $side }}" aria-label="{{ $sideName }}">
                    <h6 class="coup-side-name">{{ $sideName }}</h6>
                    <div class="coup-row">
                        <span class="coup-row-label">{{ __('Quân còn úp') }}</span>
                        <div class="coup-chips" id="coup-pool-{{ $side }}"></div>
                    </div>
                    <div class="coup-row">
                        <span class="coup-row-label">{{ __('Quân bị ăn') }}</span>
                        <div class="coup-chips" id="coup-lost-{{ $side }}"></div>
                    </div>
                </section>
            @endforeach
        </div>

        <p class="w-100 text-center mx-0 mb-0 mt-2">
            <span class="rounded d-none" id="game-over"><i class="fad fa-flag-checkered"></i> {{ __('Hết trận') }}</span>
        </p>

        <div class="text-center my-2">
            <a id="coup-switch" class="btn btn-dark btn-lg" role="button"><i class="fad fa-sync"></i> {{ __('Đổi bên') }}</a>
            @include('common.volumeBtn')
        </div>
    </div>
@endsection

@section('belowContent')
    <p class="w-100 text-center mt-0 mb-1">
        <a id="coup-resign" class="w-25 btn btn-dark btn-lg" role="button"><i class="fad fa-flag"></i> {{ __('Bỏ cuộc') }}</a>
        <a id="coup-undo" class="w-25 btn btn-dark btn-lg" role="button"><i class="fad fa-undo-alt"></i> {{ __('Đi lại') }}</a>
        <a id="coup-new" class="w-25 btn btn-dark btn-lg" role="button"><i class="fad fa-random"></i> {{ __('Ván mới') }}</a>
    </p>

    <div class="col-12">
        <div class="coup-rules mx-auto my-3">
            <h5>{{ __('Luật Cờ úp') }}</h5>
            <ol>
                <li>{{ __('Tướng hai bên đứng ngửa trong cung. 15 quân còn lại của mỗi bên được xáo ngẫu nhiên rồi úp vào 15 vị trí ban đầu.') }}</li>
                <li>{{ __('Quân úp đi theo quân vốn đứng ở vị trí đó: quân úp ở vị trí Pháo đi như Pháo, ở vị trí Mã đi như Mã.') }}</li>
                <li>{{ __('Quân được lật ngửa ngay khi đi nước đầu tiên, từ đó đi theo đúng quân thật của nó.') }}</li>
                <li>{{ __('Sĩ và Tượng đã lật được ra khỏi cung và qua sông; Tượng vẫn bị cản mắt.') }}</li>
                <li>{{ __('Quân úp bị ăn sẽ được lật ra và ghi vào bảng quân bị ăn.') }}</li>
                <li>{{ __('Bị chiếu bí hoặc hết nước đi là thua. 60 nước liên tiếp không ăn quân, không lật quân thì hòa.') }}</li>
            </ol>
        </div>
    </div>

    <style>
        /* The generic captured trays count pieces from the visible board, which a face-down
           piece would mislead. The ledger on the right replaces them on this page. */
        .xq-captured { display: none !important; }

        .coup-title { letter-spacing: .02em; }
        .coup-lede { max-width: 34em; font-size: .92rem; opacity: .8; }
        .coup-reveal-note { min-height: 1.3em; font-size: .9rem; }
        .coup-reveal-note img { width: 22px; height: 22px; vertical-align: -6px; margin: 0 2px; }

        /* Face-down pieces: the back art comes from CoUp.backImage() */
        #ban-co img.coup-hidden { filter: drop-shadow(0 2px 2px rgba(60, 34, 8, .35)); }
        #ban-co img.coup-flip { animation: coupFlip .62s cubic-bezier(.2, .9, .3, 1.15) both; }
        @keyframes coupFlip {
            0%   { rotate: y 90deg; scale: 1.28; filter: drop-shadow(0 0 0 rgba(255, 196, 64, 0)); }
            55%  { rotate: y 0deg;  scale: 1.16; filter: drop-shadow(0 0 12px rgba(255, 196, 64, .95)); }
            100% { rotate: y 0deg;  scale: 1;    filter: drop-shadow(0 0 0 rgba(255, 196, 64, 0)); }
        }

        .coup-panel { max-width: 460px; }
        .coup-modes .btn.active { color: #fff; background: #343a40; }
        .coup-ledger { display: grid; gap: .6rem; }
        .coup-side {
            border: 1px solid rgba(0, 0, 0, .12);
            border-left-width: 4px;
            border-radius: 6px;
            padding: .55rem .75rem;
            background: rgba(255, 255, 255, .55);
        }
        .coup-side-r { border-left-color: #b3261e; }
        .coup-side-b { border-left-color: #1d2b2a; }
        .coup-side-name { margin: 0 0 .35rem; font-weight: 700; }
        .coup-side-r .coup-side-name { color: #b3261e; }
        .coup-row { display: flex; align-items: center; gap: .5rem; min-height: 34px; }
        .coup-row + .coup-row { margin-top: .25rem; }
        .coup-row-label { flex: 0 0 7.5em; font-size: .82rem; opacity: .75; }
        .coup-chips { display: flex; flex-wrap: wrap; gap: .3rem; }
        .coup-chip { position: relative; display: inline-block; width: 32px; height: 32px; }
        .coup-chip img { width: 32px; height: 32px; }
        .coup-chip b {
            position: absolute; right: -4px; bottom: -3px;
            min-width: 16px; height: 16px; padding: 0 3px;
            border-radius: 8px; background: #343a40; color: #fff;
            font-size: 10px; line-height: 16px; text-align: center;
        }
        .coup-chip.was-hidden::before {
            content: '?';
            position: absolute; left: -3px; top: -4px; z-index: 1;
            width: 14px; height: 14px; border-radius: 50%;
            background: #c99a50; color: #3b2408;
            font: 700 10px/14px Georgia, serif; text-align: center;
        }
        .coup-empty { font-size: .82rem; opacity: .55; }

        .coup-rules { max-width: 46em; text-align: left; }
        .coup-rules ol { padding-left: 1.3em; line-height: 1.6; }

        @media (prefers-reduced-motion: reduce) {
            #ban-co img.coup-flip { animation: none; }
        }
    </style>

    <script src="{{ asset('js/coup.js?v=1') }}"></script>
    <script>
        const COUP_TEXT = {
            red: @json(__('Đỏ')),
            black: @json(__('Đen')),
            inCheck: @json(__('đang bị chiếu')),
            mated: @json(__('bị chiếu bí')),
            noMoves: @json(__('hết nước đi')),
            resigned: @json(__('đã bỏ cuộc')),
            wins: @json(__('thắng')),
            draw: @json(__('Hòa: 60 nước không ăn quân, không lật quân')),
            reveals: @json(__('lật ra')),
            capturedHidden: @json(__('bị ăn khi còn úp')),
            thinking: @json(__('Máy đang nghĩ…')),
            none: @json(__('Chưa có')),
            gameOver: @json(__('Hết trận')),
            confirmResign: @json(__('Bạn chắc chắn muốn bỏ cuộc?')),
            pieces: {
                k: @json(__('Tướng')), a: @json(__('Sĩ')), b: @json(__('Tượng')), n: @json(__('Mã')),
                r: @json(__('Xe')), c: @json(__('Pháo')), p: @json(__('Tốt'))
            }
        };
        const COUP_STORE = 'coup.game.v1';
        const COUP_ORDER = ['r', 'c', 'n', 'b', 'a', 'p'];

        let game = new CoUp();
        let board = null;
        let coupMask = null;
        let coupMode = 'bot';          // 'bot' | 'pvp'
        let coupBotTimer = null;
        let coupBotThinking = false;
        let coupHasMoved = false;
        let coupOrientation = 'red';

        try {
            const saved = JSON.parse(localStorage.getItem(COUP_STORE) || 'null');
            if (saved && saved.state && game.load(saved.state) && !game.game_over()) {
                coupMode = saved.mode === 'pvp' ? 'pvp' : 'bot';
                coupOrientation = saved.orientation === 'black' ? 'black' : 'red';
                coupHasMoved = game.history().length > 0;
            } else {
                game = new CoUp();
            }
        } catch (e) {
            game = new CoUp();
        }

        function coupSave () {
            try {
                localStorage.setItem(COUP_STORE, JSON.stringify({
                    state: game.exportState(), mode: coupMode, orientation: coupOrientation
                }));
            } catch (e) { /* storage unavailable: the game simply isn't kept */ }
        }

        function coupColorName (c) { return c === 'r' ? COUP_TEXT.red : COUP_TEXT.black; }

        function coupPieceUrl (code) {
            if (config && typeof config.pieceTheme === 'string') return config.pieceTheme.replace('{piece}', code);
            if (config && typeof config.pieceTheme === 'function') return config.pieceTheme(code);
            return $('#piecesUrl').val() + '/img/xiangqipieces/' + $('#piecesTheme').val() + '/' + code + '.svg';
        }

        function coupBotColor () { return coupOrientation === 'red' ? 'b' : 'r'; }
        function coupIsBotTurn () { return coupMode === 'bot' && game.turn() === coupBotColor(); }

        function coupChip (code, count, extraClass, title) {
            return '<span class="coup-chip ' + (extraClass || '') + '" title="' + title + '">' +
                '<img src="' + coupPieceUrl(code) + '" alt="' + title + '">' +
                (count > 1 ? '<b>' + count + '</b>' : '') + '</span>';
        }

        function coupRenderLedger () {
            ['r', 'b'].forEach(function (c) {
                const pool = game.unknownPool(c);
                let poolHtml = COUP_ORDER.filter(t => pool[t]).map(t =>
                    coupChip(c + t.toUpperCase(), pool[t], '', COUP_TEXT.pieces[t] + ' ×' + pool[t])).join('');
                $('#coup-pool-' + c).html(poolHtml || '<span class="coup-empty">' + COUP_TEXT.none + '</span>');

                const lost = {};
                game.captured(c).forEach(function (item) {
                    const key = item.type + (item.wasHidden ? '?' : '');
                    lost[key] = (lost[key] || 0) + 1;
                });
                let lostHtml = '';
                COUP_ORDER.forEach(function (t) {
                    [t, t + '?'].forEach(function (key) {
                        if (!lost[key]) return;
                        const hidden = key.length > 1;
                        const title = COUP_TEXT.pieces[t] + ' ×' + lost[key] + (hidden ? ' (' + COUP_TEXT.capturedHidden + ')' : '');
                        lostHtml += coupChip(c + t.toUpperCase(), lost[key], hidden ? 'was-hidden' : '', title);
                    });
                });
                $('#coup-lost-' + c).html(lostHtml || '<span class="coup-empty">' + COUP_TEXT.none + '</span>');
            });
        }

        function coupRevealNote (move) {
            if (!move || !move.revealed) { $('#coup-reveal-note').empty(); return; }
            const code = move.color + move.revealed.toUpperCase();
            $('#coup-reveal-note').html(
                coupColorName(move.color) + ' ' + COUP_TEXT.reveals +
                ' <img src="' + coupPieceUrl(code) + '" alt=""> ' + COUP_TEXT.pieces[move.revealed]);
        }

        function coupUpdateStatus () {
            const res = game.result();
            const turn = game.turn();
            let status;

            if (res) {
                if (res.reason === 'draw') {
                    status = COUP_TEXT.draw;
                } else {
                    const loser = coupColorName(res.winner === 'r' ? 'b' : 'r');
                    const how = res.reason === 'checkmate' ? COUP_TEXT.mated
                        : res.reason === 'resign' ? COUP_TEXT.resigned : COUP_TEXT.noMoves;
                    status = loser + ' ' + how + '. ' + coupColorName(res.winner) + ' ' + COUP_TEXT.wins + '!';
                }
                $('#checkmateText').hide();
                $('#game-over').removeClass('d-none').addClass('d-inline-block');
                $('#header-status').html(': ' + status + ' - ' + COUP_TEXT.gameOver);
            } else {
                status = coupColorName(turn);
                if (game.in_check()) {
                    status += ', ' + coupColorName(turn) + ' ' + COUP_TEXT.inCheck;
                    if (board && board.orientation() === (turn === 'r' ? 'red' : 'black')) $('#checkmateText').show();
                } else {
                    $('#checkmateText').hide();
                }
                if (coupBotThinking) status += ' <i class="fas fa-spinner fa-spin" title="' + COUP_TEXT.thinking + '"></i>';
                $('#game-over').removeClass('d-inline-block').addClass('d-none');
                $('#header-status').html(': ' + status);
            }

            $('#game-status').toggleClass('red', turn === 'r').toggleClass('black', turn === 'b').html(status);
            $('#coup-undo').toggleClass('disabled', !game.canUndo()).attr('aria-disabled', !game.canUndo());
            $('#coup-resign').toggleClass('disabled', !!res).attr('aria-disabled', !!res);
            $('#coup-mode-bot').toggleClass('active', coupMode === 'bot').attr('aria-pressed', coupMode === 'bot');
            $('#coup-mode-pvp').toggleClass('active', coupMode === 'pvp').attr('aria-pressed', coupMode === 'pvp');
            coupRenderLedger();
        }

        function coupAfterMove (move) {
            if (!move) return;
            if (move.revealed && coupMask) coupMask.flip(move.to);
            coupRevealNote(move);

            if (game.game_over()) {
                const res = game.result();
                if (res && res.reason === 'draw') XiangqiSound.playStalemate(); else XiangqiSound.playCheckmate();
            } else if (!coupHasMoved) {
                XiangqiSound.playOpening();
            } else if (move.check) {
                XiangqiSound.playCheck();
            } else if (move.flags.indexOf('c') !== -1) {
                XiangqiSound.playCapture();
            } else {
                XiangqiSound.playMove();
            }
            coupHasMoved = true;
            coupUpdateStatus();
            coupSave();
            coupMaybeBot();
        }

        function coupMaybeBot () {
            clearTimeout(coupBotTimer);
            coupBotThinking = false;
            if (!coupIsBotTurn() || game.game_over()) { coupUpdateStatus(); return; }
            coupBotThinking = true;
            coupUpdateStatus();
            coupBotTimer = setTimeout(function () {
                coupBotThinking = false;
                if (!coupIsBotTurn() || game.game_over()) return coupUpdateStatus();
                const choice = CoUp.bestMove(game, 2);
                const move = choice ? game.move(choice) : null;
                board.position(game.fen());
                coupAfterMove(move);
            }, 550);
        }

        // ---- Xiangqiboard callbacks (used by drag and by boardClickInteraction)
        function onDragStart (source, piece) {
            if (game.game_over() || coupBotThinking || coupIsBotTurn()) return false;
            if (piece.charAt(0) !== game.turn()) return false;
        }

        let coupPendingMove = null;
        function onDrop (source, target) {
            const move = game.move({ from: source, to: target });
            if (!move) return 'snapback';
            coupPendingMove = move;
        }

        function onSnapEnd () {
            board.position(game.fen());
            $('#FEN').val(game.publicFen());
            const move = coupPendingMove;
            coupPendingMove = null;
            coupAfterMove(move);
        }

        let config = {
            draggable: false,
            position: game.fen(),
            orientation: coupOrientation,
            onDragStart: onDragStart,
            onDrop: onDrop,
            onSnapEnd: onSnapEnd,
            showNotation: true,
            capturedBaseline: 'start'
        };
        board = Xiangqiboard('ban-co', config);
        coupMask = CoUp.attachBoard(board, game, { element: 'ban-co', pieceUrl: coupPieceUrl });
        initBoardClickInteraction(board, game, config);
        $(window).resize(board.resize);

        // Keep the ledger in the chosen piece set when the theme changes.
        if (typeof board.applyTheme === 'function') {
            const applyTheme = board.applyTheme;
            board.applyTheme = function () {
                const result = applyTheme.apply(board, arguments);
                coupMask.refresh();
                coupRenderLedger();
                return result;
            };
        }

        const coupHistory = game.history({ verbose: true });
        coupRevealNote(coupHistory[coupHistory.length - 1]);
        coupUpdateStatus();
        coupMaybeBot();

        // ---- Controls
        $('#coup-mode-bot, #coup-mode-pvp').on('click', function () {
            coupMode = $(this).data('mode');
            coupSave();
            coupMaybeBot();
        });

        $('#coup-switch').on('click', function () {
            board.flip();
            coupOrientation = board.orientation();
            coupSave();
            coupMaybeBot();
        });

        $('#coup-undo').on('click', function () {
            if (!game.canUndo()) return;
            clearTimeout(coupBotTimer);
            coupBotThinking = false;
            game.undo();
            // Against the bot, take back its reply too so it's the player's turn again.
            if (coupMode === 'bot' && coupIsBotTurn() && game.canUndo()) game.undo();
            board.position(game.fen());
            const h = game.history({ verbose: true });
            coupRevealNote(h[h.length - 1]);
            XiangqiSound.playMove();
            coupUpdateStatus();
            coupSave();
            coupMaybeBot();
        });

        $('#coup-resign').on('click', function () {
            if (game.game_over()) return;
            const loser = coupMode === 'bot' ? (coupBotColor() === 'r' ? 'b' : 'r') : game.turn();
            const doResign = function () {
                clearTimeout(coupBotTimer);
                coupBotThinking = false;
                game.resign(loser);
                XiangqiSound.playStalemate();
                coupUpdateStatus();
                coupSave();
            };
            if (typeof bootbox === 'undefined') return doResign();
            bootbox.confirm({
                message: COUP_TEXT.confirmResign,
                size: 'small',
                centerVertical: true,
                callback: function (ok) { if (ok) doResign(); }
            });
        });

        $('#coup-new').on('click', function () {
            clearTimeout(coupBotTimer);
            coupBotThinking = false;
            coupHasMoved = false;
            game.reset();
            board.position(game.fen());
            coupMask.refresh();
            $('#coup-reveal-note').empty();
            coupSave();
            coupUpdateStatus();
            coupMaybeBot();
        });
    </script>
@endsection
