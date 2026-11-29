@php
    // Dynamically map the current role to the opposite room route[cite: 2]
    $inviteRoute = null;
    if ($role === 'host') {
        $inviteRoute = 'room.guest';
    } elseif ($role === 'guest') {
        $inviteRoute = 'room.host';
    } elseif ($role === 'red') {
        $inviteRoute = 'room.black';
    } elseif ($role === 'black') {
        $inviteRoute = 'room.red';
    }
@endphp

<style>
    /* Invite panel. Colours, motifs and the piece art follow <html data-board-theme data-pieces-theme>
       (full.css: PATTERNS + SURFACES); only layout and component states live here. */
    .invite-panel { max-width: 650px; }
    .invite-panel .invite-toggle {
        position: relative;
        padding: 0.7rem 1rem 0.8rem;
        border: 0 !important;
        border-radius: 19px 19px 0 0 !important;
        font-size: 0.95rem;
    }
    .invite-panel .invite-toggle[aria-expanded="false"] { border-radius: 19px !important; }
    .invite-panel .invite-toggle:hover { transform: none; }
    /* the piece set's trim under the header button */
    .invite-panel .invite-toggle::after {
        content: "";
        position: absolute;
        left: 14px;
        right: 14px;
        bottom: 0;
        height: 5px;
        background-image: var(--xqd-rim-art);
        background-size: var(--xqd-rim-size);
        -webkit-mask-image: linear-gradient(90deg, transparent, #000 14% 86%, transparent);
        mask-image: linear-gradient(90deg, transparent, #000 14% 86%, transparent);
    }
    .invite-panel .room-code-mini { color: var(--xq-cream); letter-spacing: 1px; }

    .invite-lead { color: var(--xq-cream); font-weight: 600; text-shadow: 0 2px 4px rgba(var(--xq-shadow-rgb), 0.5); }
    .invite-lead i { color: var(--xq-accent); }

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
        border-radius: 0 12px 12px 0;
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

    /* Room code: a ticket stamped with the current General */
    .invite-room-pill {
        border: 2px dashed rgba(var(--xq-accent-rgb), 0.7);
        border-radius: 999px;
        color: var(--xq-cream);
        background: linear-gradient(180deg, rgba(var(--xq-primary-rgb), 0.55), rgba(var(--xq-surface-lo-rgb), 0.8));
        box-shadow: 0 6px 16px rgba(var(--xq-shadow-rgb), 0.45), inset 0 1px 0 rgba(var(--xq-sheen-rgb), 0.2);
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
    .invite-room-pill:hover {
        transform: translateY(-1px);
        border-color: var(--xq-accent-hi);
        box-shadow: 0 8px 22px rgba(var(--xq-shadow-rgb), 0.5), 0 0 18px rgba(var(--xq-glow-rgb), 0.35);
    }
    .invite-room-pill i { display: none; }
    .invite-room-pill strong {
        cursor: pointer;
        color: var(--xq-accent-hi);
        font-family: 'Noto Sans Mono', monospace;
        font-size: 1.1em;
        letter-spacing: 2px;
        overflow-wrap: anywhere;
    }

    .invite-sep { border-top: 1px dashed rgba(var(--xq-accent-rgb), 0.35); width: 80%; margin: 15px auto; }
    .invite-pass-label { background: transparent; border: none; color: var(--xq-accent); font-weight: 600; }
    .invite-panel .invite-pass-input { border: 1px solid var(--xq-accent) !important; border-radius: 12px 0 0 12px; color: var(--xq-ink); background: var(--xq-cream) !important; }
    .invite-panel .invite-pass-btn { border-radius: 0 12px 12px 0; }
    .invite-status { color: var(--xq-cream); font-size: 0.9em; font-weight: 600; }

    @media (prefers-reduced-motion: reduce) {
        .invite-room-pill { transition: none; }
        .invite-room-pill:hover { transform: none; }
    }
</style>

{{-- Glassmorphism Wrapper for Controls --}}
<div class="room-control-panel invite-panel xqd-surface card mb-4 mx-auto">
    @php $hasOpponent = isset($room->host_id) && isset($room->guest_id); @endphp
    <button type="button" id="invite-toggle" class="invite-toggle btn btn-danger w-100" aria-expanded="{{ $hasOpponent ? 'false' : 'true' }}" aria-controls="invite-body">
        <i class="fad fa-user-plus"></i> {{ __('Mời bạn bè') }} · <span class="room-code-mini">{{ $roomCode }}</span>
        <i class="fas fa-chevron-down invite-chevron"></i>
    </button>
    <div id="invite-body" class="card-body p-3 text-center {{ $hasOpponent ? 'd-none' : '' }}">

        {{-- Show the invite link for any active playing role --}}
        @if ($inviteRoute)
            <p class="invite-lead w-100 text-center mt-0 mb-2">
                <i class="fad fa-external-link-alt"></i> {{ __("Mời bạn bè chơi bằng cách gửi liên kết bên dưới") }}.
            </p>

            {{-- Changed pulse-light to pulse-gold for the liquid royal theme --}}
            <div id="copy-url-invite" class="input-group mb-3 w-75 mx-auto pulse-gold" data-toggle="tooltip" data-placement="bottom" data-original-title="{{ __('Ấn để sao chép') }}">
                <div class="input-group-prepend">
                    <span class="input-group-text" id="url-addon-invite">
                        <i class="fal fa-copy"></i>
                    </span>
                </div>
                {{-- Form control automatically inherits the gold/wood styling from CSS --}}
                <input data-step="1" data-intro="{{ __('Ấn vào đây để mời bạn bè cùng chơi') }}" type="text" class="form-control" id="url-invite" value="{{ localized_url($inviteRoute, ['code' => $roomCode]) }}" readonly>
            </div>

            {{-- Subtle QR code for the same invite link. Rendered client-side (no extra request),
                 tap/click/Enter to enlarge it. Hidden automatically if the library fails to load. --}}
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

        <p id="room-code" class="w-100 text-center mt-0 mb-2">
            {{-- Replaced generic alert-dark with a custom Liquid Glass Ruby Pill --}}
            <span data-step="{{ $role === 'host' ? '2' : '1' }}" data-intro="{{ __('Dùng mã phòng này để tìm kiếm trận đấu') }}" class="invite-room-pill d-inline-block px-4 py-2" role="alert" data-toggle="tooltip" data-placement="bottom" data-original-title="{{ __('Sao chép mã phòng này nhé') }}">
                <i class="fad fa-trophy-alt"></i> {{ __('Mã phòng') }}:
                <strong>
                    {{ $roomCode }}
                </strong>
            </span>
            <input type="hidden" id="room-code-input" value="{{ $roomCode }}">
        </p>

        {{-- Change Password Section seamlessly integrated into the panel --}}
        @if ($role === 'host' && $room['pass'] != null)
            <hr class="invite-sep">
            <div data-step="3" data-intro="{{ __('Ấn vào đây để thay đổi mật khẩu') }}" id="change-pass" class="input-group mt-3 w-75 mx-auto">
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
<script src="{{ asset('js/qrcode-generator.js?v=1') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inviteToggle = document.getElementById('invite-toggle');
        const inviteBody = document.getElementById('invite-body');
        if (inviteToggle && inviteBody) {
            inviteToggle.addEventListener('click', function () {
                const open = inviteBody.classList.toggle('d-none') === false;
                inviteToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        // --- 1. Copy Invite Link Mechanism ---
        const copyUrlContainer = document.getElementById('copy-url-invite');
        const urlInput = document.getElementById('url-invite');

        if (copyUrlContainer && urlInput) {
            // Add pointer cursor for better UX
            copyUrlContainer.style.cursor = 'pointer';

            copyUrlContainer.addEventListener('click', function () {
                // Select the text field (helpful for mobile viewports)
                urlInput.select();
                urlInput.setSelectionRange(0, 99999);

                // Copy to clipboard
                navigator.clipboard.writeText(urlInput.value).then(function() {
                    // Update Bootstrap tooltip to show success feedback
                    if (typeof $ !== 'undefined') {
                        $(copyUrlContainer).attr('data-original-title', '{{ __("Đã sao chép!") }}').tooltip('show');

                        // Revert tooltip text after 2 seconds
                        setTimeout(function() {
                            $(copyUrlContainer).attr('data-original-title', '{{ __("Ấn để sao chép") }}');
                        }, 2000);
                    }
                }).catch(function(err) {
                    console.error('Failed to copy the link: ', err);
                });
            });
        }

        // --- QR code for the invite link ---
        (function () {
            const wrap = document.getElementById('invite-qr-wrap');
            const holder = document.getElementById('invite-qr-svg');
            const qrBtn = document.getElementById('invite-qr');
            const link = document.getElementById('url-invite');
            if (!wrap || !holder || !qrBtn || !link || typeof qrcode !== 'function') return;

            try {
                const qr = qrcode(0, 'M');
                qr.addData(link.value);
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

        // --- 2. Copy Room Code Mechanism ---
        const roomCodeSpan = document.querySelector('#room-code span');
        const roomCodeInput = document.getElementById('room-code-input');

        if (roomCodeSpan && roomCodeInput) {
            // Add pointer cursor to indicate clickability
            roomCodeSpan.style.cursor = 'pointer';

            roomCodeSpan.addEventListener('click', function () {
                // Copy hidden input value to clipboard
                navigator.clipboard.writeText(roomCodeInput.value).then(function() {
                    // Update Bootstrap tooltip to show success feedback
                    if (typeof $ !== 'undefined') {
                        $(roomCodeSpan).attr('data-original-title', '{{ __("Đã sao chép!") }}').tooltip('show');

                        // Revert tooltip text after 2 seconds
                        setTimeout(function() {
                            $(roomCodeSpan).attr('data-original-title', '{{ __("Sao chép mã phòng này nhé") }}');
                        }, 2000);
                    }
                }).catch(function(err) {
                    console.error('Failed to copy the room code: ', err);
                });
            });
        }
    });
</script>
