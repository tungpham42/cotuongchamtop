{{--
    Invite panel: a collapsible "invite a friend" card shared by every page that hands out a link.
    Used by the PvP room layout (room_master), board.blade.php and boardAi.blade.php.

    All params are optional:
      inviteUrl   Link to share. Default: the opposite-seat room URL derived from $role + $roomCode.
      roomCode    Room code. When empty the room-code pill is not rendered (board / board-vs-AI pages).
      role        host | guest | red | black | watch | random (room pages only). Also gates the password form.
      room        Room model/array (opponent detection for the collapsed state, room password).
      urlStep     Tour step number (intro.js) of the link field.      Default 1.
      codeStep    Tour step number of the room-code pill.             Default: host 2, otherwise 1.
      passStep    Tour step number of the change-password form.       Default 3.
      inviteOpen  Force the initial state. Default: collapsed only once both players are seated.

    Look: colours, motifs and piece art follow <html data-board-theme data-pieces-theme>
    (full.css: PATTERNS -> .xqd-band, SURFACES -> .xqd-surface, --xqd-piece-red). Only layout and
    component states live in this file.
--}}
@php
    $role      = $role ?? null;
    $roomCode  = $roomCode ?? '';
    $room      = $room ?? null;

    // Opposite seat of the current role: that is the link the other player needs.
    $roomRoutes = ['host' => 'room.guest', 'guest' => 'room.host', 'red' => 'room.black', 'black' => 'room.red'];
    if (empty($inviteUrl) && $roomCode !== '' && isset($roomRoutes[$role])) {
        $inviteUrl = localized_url(room_page_key($roomRoutes[$role], $room), ['code' => $roomCode]);
    }
    $inviteUrl = $inviteUrl ?? null;

    $urlStep  = $urlStep  ?? 1;
    $codeStep = $codeStep ?? ($role === 'host' ? 2 : 1);
    $passStep = $passStep ?? 3;

    $hasOpponent = isset($room->host_id) && isset($room->guest_id);
    $isOpen      = $inviteOpen ?? !$hasOpponent;
    $showPass    = $role === 'host' && ($room['pass'] ?? null) != null;
@endphp

<style>
    /* Layout and component states only; every colour below is a data-board-theme token. */
    .invite-panel { max-width: 650px; }

    /* Header strip = .xqd-band (board motifs + the piece set's rim come from full.css). */
    .invite-panel .invite-toggle {
        display: block;
        width: 100%;
        padding: 0.7rem 1rem 0.85rem;
        border: 0;
        border-radius: 19px 19px 0 0;
        font-size: 0.95rem;
        font-weight: 700;
        letter-spacing: 0.2px;
        color: var(--xq-cream);
        text-shadow: 0 1px 3px rgba(var(--xq-shadow-rgb), 0.6);
        cursor: pointer;
    }
    .invite-panel .invite-toggle[aria-expanded="false"] { border-radius: 19px; }
    .invite-panel .invite-toggle:focus-visible {
        outline: 2px solid var(--xq-accent-hi);
        outline-offset: -4px;
    }
    .invite-panel .invite-toggle > i:first-child { color: var(--xq-accent-hi); }
    .invite-panel .room-code-mini { color: var(--xq-accent-hi); letter-spacing: 1px; }

    .invite-lead { color: var(--xq-cream); font-weight: 600; text-shadow: 0 2px 4px rgba(var(--xq-shadow-rgb), 0.5); }
    .invite-lead i { color: var(--xq-accent); }

    /* Link field */
    #copy-url-invite { border-radius: 12px; cursor: pointer; box-shadow: 0 6px 18px rgba(var(--xq-shadow-rgb), 0.45); }
    #url-addon-invite {
        border: 1px solid var(--xq-accent);
        border-right: none;
        border-radius: 12px 0 0 12px;
        color: var(--xq-ink);
        background: linear-gradient(180deg, var(--xq-accent-hi), var(--xq-accent-lo));
    }
    .invite-panel #url-invite {
        border: 1px solid var(--xq-accent) !important;
        border-left: none !important;
        border-radius: 0 12px 12px 0 !important;
        font-weight: 600;
        color: var(--xq-ink);
        background: var(--xq-cream) !important;
        cursor: pointer;
    }

    /* QR seal: themed ring, cream card (the ink stays dark so it scans) */
    .invite-panel .invite-qr-frame {
        background: conic-gradient(from var(--qr-angle), var(--xq-accent), rgb(var(--xq-primary-light-rgb)), var(--xq-highlight), var(--xq-accent), var(--xq-primary), var(--xq-accent));
    }
    .invite-panel .invite-qr-card { background: linear-gradient(145deg, #fff, var(--xq-cream) 60%, var(--xq-paper)); }
    .invite-panel .invite-qr-caption { color: var(--xq-cream); opacity: 0.75; }
    .invite-panel .invite-qr-caption i { color: var(--xq-accent); }

    /* Room code: a ticket stamped with the General of the current piece set */
    .invite-room-pill {
        border: 2px dashed rgba(var(--xq-accent-rgb), 0.7);
        border-radius: 999px;
        color: var(--xq-cream);
        background: linear-gradient(180deg, rgba(var(--xq-primary-rgb), 0.55), rgba(var(--xq-surface-lo-rgb), 0.8));
        box-shadow: 0 6px 16px rgba(var(--xq-shadow-rgb), 0.45), inset 0 1px 0 rgba(var(--xq-sheen-rgb), 0.2);
        cursor: pointer;
        transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
    }
    .invite-room-pill::before {
        content: "";
        display: inline-block;
        width: 30px;
        height: 30px;
        margin: -4px 10px -4px -10px;
        vertical-align: -5px;
        background: var(--xqd-piece-red) center / contain no-repeat;
        filter: var(--xq-piece-filter, none);
    }
    .invite-room-pill:hover,
    .invite-room-pill:focus-visible {
        transform: translateY(-1px);
        border-color: var(--xq-accent-hi);
        box-shadow: 0 8px 22px rgba(var(--xq-shadow-rgb), 0.5), 0 0 18px rgba(var(--xq-glow-rgb), 0.35);
        outline: none;
    }
    .invite-room-pill i { display: none; }
    .invite-room-pill strong {
        color: var(--xq-accent-hi);
        font-family: 'Noto Sans Mono', monospace;
        font-size: 1.1em;
        letter-spacing: 2px;
        overflow-wrap: anywhere;
    }

    /* Password form (host of a private room) */
    .invite-sep { border-top: 1px dashed rgba(var(--xq-accent-rgb), 0.35); width: 80%; margin: 15px auto; }
    .invite-pass-label { background: transparent; border: none; color: var(--xq-accent); font-weight: 600; }
    .invite-panel .invite-pass-input { border: 1px solid var(--xq-accent) !important; border-radius: 12px 0 0 12px; color: var(--xq-ink); background: var(--xq-cream) !important; }
    .invite-panel .invite-pass-btn { border-radius: 0 12px 12px 0; }
    .invite-status { color: var(--xq-cream); font-size: 0.9em; font-weight: 600; }

    @media (prefers-reduced-motion: reduce) {
        .invite-room-pill { transition: none; }
        .invite-room-pill:hover,
        .invite-room-pill:focus-visible { transform: none; }
    }
</style>

<div class="room-control-panel invite-panel xqd-surface card w-100 mb-4 mx-auto">
    <button type="button" id="invite-toggle" class="invite-toggle xqd-band" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-controls="invite-body">
        <i class="fad fa-user-plus"></i> {{ __('Mời bạn bè') }}@if ($roomCode !== '') · <span class="room-code-mini">{{ $roomCode }}</span>@endif
        <i class="fas fa-chevron-down invite-chevron"></i>
    </button>
    <div id="invite-body" class="card-body p-3 text-center {{ $isOpen ? '' : 'd-none' }}">

        @if ($inviteUrl)
            <p class="invite-lead w-100 text-center mt-0 mb-2">
                <i class="fad fa-external-link-alt"></i> {{ __("Mời bạn bè chơi bằng cách gửi liên kết bên dưới") }}.
            </p>

            <div id="copy-url-invite" class="input-group mb-3 w-75 mx-auto pulse-gold" data-toggle="tooltip" data-placement="bottom" data-original-title="{{ __('Ấn để sao chép') }}">
                <div class="input-group-prepend">
                    <span class="input-group-text" id="url-addon-invite">
                        <i class="fal fa-copy"></i>
                    </span>
                </div>
                <input data-step="{{ $urlStep }}" data-intro="{{ __('Ấn vào đây để mời bạn bè cùng chơi') }}" type="text" class="form-control" id="url-invite" value="{{ $inviteUrl }}" aria-label="{{ __('Mời bạn bè') }}" readonly>
            </div>

            {{-- QR code for the same link. Rendered client-side (no extra request); tap/click/Enter to enlarge.
                 Stays hidden when the library fails to load. --}}
            <div id="invite-qr-wrap" class="invite-qr-wrap d-none">
                <div id="invite-qr" class="invite-qr" role="button" tabindex="0" aria-pressed="false" aria-label="{{ __('Quét mã QR để vào phòng') }}" title="{{ __('Quét mã QR để vào phòng') }}">
                    <span class="invite-qr-frame">
                        <span class="invite-qr-card">
                            <span id="invite-qr-svg" class="invite-qr-svg"></span>
                        </span>
                    </span>
                </div>
                <span class="invite-qr-caption"><i class="fad fa-qrcode"></i> {{ __('Quét mã QR để vào phòng') }}</span>
            </div>
        @endif

        @if ($roomCode !== '')
            <p id="room-code" class="w-100 text-center mt-0 mb-2">
                <span data-step="{{ $codeStep }}" data-intro="{{ __('Dùng mã phòng này để tìm kiếm trận đấu') }}" class="invite-room-pill d-inline-block px-4 py-2" role="button" tabindex="0" data-toggle="tooltip" data-placement="bottom" data-original-title="{{ __('Sao chép mã phòng này nhé') }}">
                    <i class="fad fa-trophy-alt"></i> {{ __('Mã phòng') }}:
                    <strong>{{ $roomCode }}</strong>
                </span>
                <input type="hidden" id="room-code-input" value="{{ $roomCode }}">
            </p>
        @endif

        @if ($showPass)
            <hr class="invite-sep">
            <div data-step="{{ $passStep }}" data-intro="{{ __('Ấn vào đây để thay đổi mật khẩu') }}" id="change-pass" class="input-group mt-3 w-75 mx-auto">
                <div class="input-group-prepend">
                    <span class="input-group-text invite-pass-label">
                        <i class="fad fa-key"></i>&nbsp;{{ __('Mật khẩu mới') }}
                    </span>
                </div>
                <input type="password" id="inputPassword" class="form-control invite-pass-input" placeholder="********" />
                <div class="input-group-append">
                    <button type="submit" class="btn btn-dark invite-pass-btn" onclick="validateForm();">{{ __('Đổi') }}</button>
                </div>
            </div>
            <div id="status" class="invite-status w-100 text-center mt-2"></div>
        @endif
    </div>
</div>

@if ($inviteUrl)
    <script src="{{ asset('js/qrcode-generator.js?v=1') }}"></script>
@endif
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const T_COPIED = @json(__('Đã sao chép!'));

        // Clipboard write with a fallback for non-secure contexts (plain http, older webviews).
        function copyText(text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text);
            }
            return new Promise(function (resolve, reject) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy') ? resolve() : reject(new Error('copy command rejected')); }
                catch (e) { reject(e); }
                finally { document.body.removeChild(ta); }
            });
        }

        // Click (and Enter/Space for role="button") copies `getText()` and flashes a tooltip for 2s.
        function bindCopy(el, getText, restingTip) {
            if (!el) return;
            const run = function () {
                copyText(getText()).then(function () {
                    if (typeof $ === 'undefined') return;
                    $(el).attr('data-original-title', T_COPIED).tooltip('show');
                    setTimeout(function () { $(el).attr('data-original-title', restingTip); }, 2000);
                }).catch(function (err) {
                    console.error('Failed to copy: ', err);
                });
            };
            el.addEventListener('click', run);
            if (el.getAttribute('role') === 'button') {
                el.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); run(); }
                });
            }
        }

        // --- Collapse / expand ---
        const inviteToggle = document.getElementById('invite-toggle');
        const inviteBody = document.getElementById('invite-body');
        if (inviteToggle && inviteBody) {
            inviteToggle.addEventListener('click', function () {
                const open = inviteBody.classList.toggle('d-none') === false;
                inviteToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        // --- Copy the invite link ---
        const urlInput = document.getElementById('url-invite');
        if (urlInput) {
            bindCopy(document.getElementById('copy-url-invite'), function () {
                urlInput.select();
                urlInput.setSelectionRange(0, 99999);
                return urlInput.value;
            }, @json(__('Ấn để sao chép')));
        }

        // --- Copy the room code ---
        const roomCodeInput = document.getElementById('room-code-input');
        if (roomCodeInput) {
            bindCopy(document.querySelector('#room-code .invite-room-pill'), function () {
                return roomCodeInput.value;
            }, @json(__('Sao chép mã phòng này nhé')));
        }

        // --- QR code for the invite link ---
        (function () {
            const wrap = document.getElementById('invite-qr-wrap');
            const holder = document.getElementById('invite-qr-svg');
            const qrBtn = document.getElementById('invite-qr');
            if (!wrap || !holder || !qrBtn || !urlInput || typeof qrcode !== 'function') return;

            try {
                const qr = qrcode(0, 'M');
                qr.addData(urlInput.value);
                qr.make();

                const n = qr.getModuleCount();
                const margin = 1; // extra quiet zone, on top of the card padding
                const size = n + margin * 2;
                let rects = '';
                for (let r = 0; r < n; r++) {
                    for (let c = 0; c < n; c++) {
                        if (qr.isDark(r, c)) {
                            rects += '<rect x="' + (c + margin) + '" y="' + (r + margin) + '" width="1.02" height="1.02" rx="0.32"/>';
                        }
                    }
                }
                // Theme crimson -> ink gradient keeps strong contrast on the cream card, so it stays scannable.
                holder.innerHTML =
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" shape-rendering="geometricPrecision" role="img" aria-hidden="true">' +
                    '<defs><linearGradient id="inviteQrInk" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="' + size + '" y2="' + size + '">' +
                    '<stop offset="0" style="stop-color: var(--xq-crimson, #8a1515)"/><stop offset="0.55" style="stop-color: var(--xq-ink, #2a0a0a)"/><stop offset="1" style="stop-color: var(--xq-ink, #0b0c10)"/>' +
                    '</linearGradient></defs>' +
                    '<g fill="url(#inviteQrInk)">' + rects + '</g></svg>';
                wrap.classList.remove('d-none');
            } catch (err) {
                console.error('Could not build the invite QR code: ', err);
                return;
            }

            const toggleQr = function () {
                const zoomed = qrBtn.classList.toggle('is-zoomed');
                qrBtn.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
            };
            qrBtn.addEventListener('click', toggleQr);
            qrBtn.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleQr(); }
            });
        })();
    });
</script>
