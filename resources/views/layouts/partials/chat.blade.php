@php
// Per-locale log folder / suffix / session name live in config('locales.chat')
// (see App\Services\ChatLogService) so every supported language is handled
// here without a hardcoded map.
$chatLogs   = app(\App\Services\ChatLogService::class);
$chatLocale = app()->getLocale();

abort_if($chatLogs->normalizeRoomCode($roomCode ?? null) === null, 404);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($chatLogs->sessionName($roomCode, $chatLocale));
    session_start();
}

$room_path = $chatLogs->path($roomCode, $chatLocale);
$log_path  = $chatLogs->url($roomCode, $chatLocale);

$chatLogs->ensureExists($roomCode, __('Phòng được tạo'), $chatLocale);

if (isset($_GET['logout'])) {
    if (isset($_SESSION['name'])) {
        $logout_message = "<div class='msgln system-msg'><span class='chat-time'>".date("H:i")."</span> <span class='left-info'>".__('Người dùng')." <b>". $_SESSION['name'] ."</b> ".__('đã rời phòng chat.')."</span></div>\n";
        $chatLogs->append($roomCode, $logout_message, $chatLocale);
        $_SESSION = [];
        setcookie('cotuong_name', '', time() - 3600, "/");
    }
}

if (isset($_POST['enter'])) {
    if ($_POST['name'] != "") {
        $_SESSION['name'] = stripslashes(htmlspecialchars($_POST['name']));
        setcookie('cotuong_name', $_SESSION['name'], time() + (86400 * 30), "/");
        $login_message = "<div class='msgln system-msg'><span class='chat-time'>".date("H:i")."</span> <span class='enter-info'>".__('Người dùng')." <b>". $_SESSION['name'] ."</b> ".__('đã vào phòng chat.')."</span></div>\n";
        $chatLogs->append($roomCode, $login_message, $chatLocale);
    }
}

$initialLog = is_file($room_path) ? file_get_contents($room_path) : '';
@endphp

<style>
/* ==========================================================================
   PLAYER CHAT
   Follows <html data-board-theme data-pieces-theme> (full.css: PATTERNS + SURFACES).
   Buttons are regular themed .btn elements; only their size is set here.
   ========================================================================== */
#chat-wrapper {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    width: 100%;
    max-width: 420px;
    height: 450px;
    margin: 0 auto;
    overflow: hidden;
    font-family: "Plus Jakarta Sans", "Noto Sans JP", sans-serif;
}

#menu {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 12px 16px 15px;
}
#menu p.welcome {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    margin: 0;
    font-size: 15px;
    font-weight: 600;
    color: var(--xq-cream);
    text-shadow: 0 1px 4px rgba(var(--xq-shadow-rgb), 0.85);
    overflow-wrap: anywhere;
}
#menu p.welcome::before {
    content: "";
    flex: 0 0 34px;
    height: 34px;
    background: var(--xqd-piece-red) center / contain no-repeat;
    filter: var(--xq-piece-filter, none);
}
#menu p.welcome b { color: var(--xq-accent-hi); font-weight: bold; text-transform: uppercase; }
#menu p.welcome i { color: var(--xq-accent-hi); }
#chat-wrapper a#exit { flex: none; border-radius: 999px; font-size: 12px; }

/* Messages sit on the board's own page pattern */
#chatbox {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 20px 16px;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: rgba(var(--xq-accent-rgb), 0.65) transparent;
    background-color: rgba(var(--xq-shadow-rgb), 0.28);
    background-image: var(--xq-body-pattern, none);
    background-size: var(--xq-body-pattern-size, auto);
}
#chatbox::-webkit-scrollbar { width: 8px; }
#chatbox::-webkit-scrollbar-track { background: transparent; }
#chatbox::-webkit-scrollbar-thumb { background: linear-gradient(180deg, var(--xq-accent-hi), var(--xq-accent-lo)); border: 2px solid rgb(var(--xq-surface-deep-rgb)); border-radius: 6px; }

.msg-container {
    display: flex;
    flex-direction: column;
    max-width: 85%;
    animation: slideUpFade 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.msg-content {
    padding: 10px 14px;
    font-size: 15px;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
.msg-content a { color: var(--xq-accent-hi); text-decoration: underline; }
.msg-meta {
    margin: 0 4px 4px;
    font-size: 12px;
    font-weight: bold;
    color: rgba(var(--xq-highlight-rgb), 0.75);
}

/* Other player: the black side */
.message-theirs { align-self: flex-start; }
.message-theirs .msg-meta { display: flex; align-items: center; gap: 5px; }
.message-theirs .msg-meta::before {
    content: "";
    width: 18px;
    height: 18px;
    background: var(--xqd-piece-black) center / contain no-repeat;
}
.message-theirs .msg-meta b { color: var(--xq-accent); }
.message-theirs .msg-content {
    color: var(--xq-cream);
    background: linear-gradient(180deg, rgb(var(--xq-surface-hi-rgb)), rgb(var(--xq-surface-rgb)));
    border: 1px solid rgba(var(--xq-accent-rgb), 0.3);
    border-radius: 4px 16px 16px 16px;
    box-shadow: 0 4px 12px rgba(var(--xq-shadow-rgb), 0.4), inset 0 1px 0 rgba(var(--xq-sheen-rgb), 0.12);
}

/* You: the theme's primary lacquer */
.message-mine { align-self: flex-end; }
.message-mine .msg-meta { text-align: right; }
.message-mine .msg-content {
    color: #fff;
    background: linear-gradient(180deg, rgb(var(--xq-primary-mid-rgb)), var(--xq-primary));
    border: 1px solid rgba(var(--xq-accent-hi-rgb), 0.6);
    border-radius: 16px 4px 16px 16px;
    box-shadow: 0 5px 14px rgba(var(--xq-primary-rgb), 0.4), inset 0 1px 0 rgba(var(--xq-sheen-rgb), 0.35);
}
.message-mine .msg-content a { color: #fff; }

.message-system {
    flex-direction: row;
    flex-wrap: wrap;
    justify-content: center;
    column-gap: 8px;
    align-self: center;
    max-width: 90%;
    margin: 4px 0;
    padding: 6px 16px;
    border: 1px dashed rgba(var(--xq-accent-rgb), 0.55);
    border-radius: 999px;
    color: var(--xq-accent-hi);
    background: rgba(var(--xq-surface-deep-rgb), 0.9);
    font-family: "Texturina", serif;
    font-size: 13px;
    font-style: italic;
    font-weight: bold;
    text-align: center;
}
.message-system .welcome-info { color: var(--xq-cream); }
.message-system .enter-info { color: var(--xq-accent-hi); }
.message-system .left-info { color: #ff9a8f; }

#footer-action {
    padding: 14px;
    border-top: 1px solid rgba(var(--xq-accent-rgb), 0.28);
    background: rgba(var(--xq-surface-lo-rgb), 0.85);
}
#guest-action { display: flex; flex-direction: column; }
#login-form-inline,
#message-form { display: flex; align-items: center; gap: 10px; width: 100%; }

#name, #usermsg {
    flex: 1;
    min-width: 0;
    padding: 12px 18px;
    font-size: 15px;
    font-weight: 600;
    color: var(--xq-ink);
    background: var(--xq-cream);
    border: 2px solid rgba(var(--xq-accent-rgb), 0.6);
    border-radius: 999px;
    box-shadow: inset 0 2px 5px rgba(var(--xq-shadow-rgb), 0.18);
    outline: none;
    transition: border-color 0.25s ease, box-shadow 0.25s ease;
}
#name::placeholder, #usermsg::placeholder { color: var(--xq-ink); opacity: 0.6; }
#name:focus, #usermsg:focus {
    border-color: var(--xq-accent);
    box-shadow: 0 0 0 4px rgba(var(--xq-accent-rgb), 0.3);
}

/* Send / sign in: round, like a piece */
#chat-wrapper #enter,
#chat-wrapper #submitmsg {
    display: flex;
    flex: 0 0 48px;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    padding: 0;
    border-radius: 50%;
    font-size: 18px;
}
.error {
    margin-top: 10px;
    padding: 8px 12px;
    color: #fff;
    background: #a3201a;
    border: 1px solid rgba(var(--xq-accent-rgb), 0.6);
    border-radius: 12px;
    font-size: 13px;
    font-weight: bold;
    text-align: center;
}

@keyframes slideUpFade {
    from { opacity: 0; transform: translateY(15px) scale(0.95); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
@media (prefers-reduced-motion: reduce) {
    .msg-container { animation: none; }
}
</style>

<!-- Hidden div to hold initial payload for immediate render -->
<div id="raw-chat-log" style="display:none;">{!! $initialLog !!}</div>

<div id="chat-wrapper" class="xqd-surface">
    <div id="menu" class="xqd-band">
        @php if (!isset($_SESSION['name'])) { @endphp
            <p class="welcome"><i class="fas fa-eye"></i></p>
        @php } else { @endphp
            <p class="welcome">{{ __('Chào bạn') }}, <b>@php echo $_SESSION['name']; @endphp</b></p>
            <a id="exit" class="btn btn-dark btn-sm" href="javascript:void(0);">{{ __("Thoát") }}</a>
        @php } @endphp
    </div>

    <!-- Chatbox is always visible -->
    <div id="chatbox"></div>

    <!-- The Action Footer swaps based on auth state -->
    <div id="footer-action">
        @php if (!isset($_SESSION['name'])) { @endphp
            <div id="guest-action">
                <form id="login-form-inline" method="post" action="javascript:void(0)">
                    @csrf
                    <input type="text" name="name" id="name" placeholder="{{ __('Danh xưng của ngài...') }}" value="{{ Auth::check() ? Auth::user()->name : (isset($_COOKIE['cotuong_name']) ? $_COOKIE['cotuong_name'] : '') }}" required />
                    <button type="submit" name="enter" id="enter" class="btn btn-danger pulse-gold" title="{{ __('Báo danh') }}">
                        <i class="fas fa-sign-in-alt"></i>
                    </button>
                </form>
                <div id="login-error" class="error" style="display:none;"></div>
            </div>
        @php } else { @endphp
            <form name="message" id="message-form">
                <input name="usermsg" type="text" id="usermsg" placeholder="{{ __('Nhập tin nhắn...') }}" required="required" autocomplete="off" />
                <button name="submitmsg" type="submit" id="submitmsg" class="btn btn-danger">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        @php } @endphp
    </div>
</div>

<script>
(function bootChat() {
    // jQuery may be deferred / loaded after this partial: wait for it.
    if (!window.jQuery) { return setTimeout(bootChat, 50); }
    window.jQuery(function ($) {
    let currentUser = "{{ isset($_SESSION['name']) ? addslashes($_SESSION['name']) : '' }}";
    let lastScrollHeight = 0;
    let renderedMessageCount = 0;
    let chatInterval = null;

    function renderGuestState() {
        let defaultName = "{{ Auth::check() ? Auth::user()->name : (isset($_COOKIE['cotuong_name']) ? $_COOKIE['cotuong_name'] : '') }}";

        $("#menu").html(`<p class="welcome"><i class="fas fa-eye"></i></p>`);

        $("#footer-action").html(`
            <div id="guest-action">
                <form id="login-form-inline" method="post" action="javascript:void(0)">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="text" name="name" id="name" placeholder="{{ __('Danh xưng của ngài...') }}" value="${defaultName}" required />
                    <button type="submit" name="enter" id="enter" class="btn btn-danger pulse-gold" title="{{ __('Báo danh') }}">
                        <i class="fas fa-sign-in-alt"></i>
                    </button>
                </form>
                <div id="login-error" class="error" style="display:none;"></div>
            </div>
        `);
    }

    function renderUserState(name) {
        $("#menu").html(`
            <p class="welcome">{{ __('Chào bạn') }}, <b>${name}</b></p>
            <a id="exit" class="btn btn-dark btn-sm" href="javascript:void(0);">{{ __("Thoát") }}</a>
        `);

        $("#footer-action").html(`
            <form name="message" id="message-form">
                <input name="usermsg" type="text" id="usermsg" placeholder="{{ __('Nhập tin nhắn...') }}" required="required" autocomplete="off" />
                <button name="submitmsg" type="submit" id="submitmsg" class="btn btn-danger">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        `);
    }

    function parseAndRenderChat($newElements) {
        let formattedHtml = '';

        $newElements.each(function() {
            let $this = $(this);

            if ($this.hasClass('system-msg') || $this.find('.welcome-info, .left-info, .enter-info').length > 0) {
                $this.addClass('msg-container message-system');
                formattedHtml += $this.prop('outerHTML');
                return;
            }

            let $user = $this.find('.user-name');
            if ($user.length) {
                let userName = $user.text().trim();
                let rawTime = $this.find('.chat-time').text().trim();
                let timeOnly = rawTime.split('|').pop().trim();

                let $clone = $this.clone();
                $clone.find('.chat-time, .user-name').remove();
                $clone.find('br').last().remove();
                let msgText = $clone.html().trim();

                let isMine = (currentUser !== "") && (userName === currentUser);
                let bubbleClass = isMine ? 'message-mine' : 'message-theirs';
                let metaText = isMine ? timeOnly : `<b>${userName}</b> • ${timeOnly}`;

                formattedHtml += `
                    <div class="msg-container ${bubbleClass}">
                        <div class="msg-meta">${metaText}</div>
                        <div class="msg-content">${msgText}</div>
                    </div>
                `;
            }
        });

        return formattedHtml;
    }

    function initializeChat() {
        let rawHtml = $("#raw-chat-log").html();
        if (rawHtml && rawHtml.trim() !== '') {
            let $temp = $('<div>').html(rawHtml);
            let $allMessages = $temp.find('.msgln');

            if ($allMessages.length > 0) {
                let newFormattedHtml = parseAndRenderChat($allMessages);
                $("#chatbox").append(newFormattedHtml);
                renderedMessageCount = $allMessages.length;

                let chatbox = $("#chatbox")[0];
                chatbox.scrollTop = chatbox.scrollHeight;
                lastScrollHeight = chatbox.scrollHeight;
            }
        }
    }

    function loadLog(forceScroll = false) {
        if ($("#chatbox").length === 0 || $("#chatbox").is(":hidden")) return;

        $.ajax({
            url: "{{ $log_path }}",
            cache: false,
            success: function (html) {
                let chatbox = $("#chatbox")[0];
                let isScrolledToBottom = chatbox.scrollHeight - chatbox.clientHeight <= chatbox.scrollTop + 50;

                let $temp = $('<div>').html(html);
                let $allMessages = $temp.find('.msgln');

                if ($allMessages.length > renderedMessageCount) {
                    let $newMessages = $allMessages.slice(renderedMessageCount);
                    let newFormattedHtml = parseAndRenderChat($newMessages);

                    $("#chatbox").append(newFormattedHtml);
                    renderedMessageCount = $allMessages.length;

                    if (forceScroll || isScrolledToBottom || lastScrollHeight === 0) {
                        chatbox.scrollTop = chatbox.scrollHeight;
                    }
                    lastScrollHeight = chatbox.scrollHeight;
                }
            },
            error: function (xhr, status, error) {
                console.error("Error loading chat log:", xhr, status, error);
            }
        });
    }

    initializeChat();
    chatInterval = setInterval(() => loadLog(false), 1500);

    // Dynamic Login Form Submission
    $("#chat-wrapper").on("submit", "#login-form-inline", function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        const name = $("#name").val().trim();
        if (name === "") {
            $("#login-error").text("{{ __('Vui lòng điền tên') }}").show();
            return false;
        }

        currentUser = name;

        renderedMessageCount = 0;
        $("#chatbox").empty();

        renderUserState(name);

        $.ajax({
            url: "{{ route('chat.enter') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                roomCode: "{{ $roomCode }}",
                lang: "{{ app()->getLocale() }}",
                name: name
            },
            success: function () {
                initializeChat();
                loadLog(true);
            },
            error: function () {
                currentUser = "";
                renderGuestState();
                $("#login-error").text("{{ __('Lỗi đăng nhập. Xin thử lại.') }}").show();
            }
        });
        return false;
    });

    // Submitting Chat Message to Unified Route
    $("#chat-wrapper").on("submit", "#message-form", function (e) {
        e.preventDefault();
        const clientmsg = $("#usermsg").val().trim();
        if (clientmsg === "") return false;

        $.post("{{ route('chat.post') }}", {
            roomCode: "{{ $roomCode }}",
            lang: "{{ app()->getLocale() }}",
            text: clientmsg,
            _token: "{{ csrf_token() }}"
        }, function() {
            loadLog(true);
        });

        $("#usermsg").val("");
        return false;
    });

    // Exiting Chat
    $("#chat-wrapper").on("click", "#exit", function (e) {
        e.preventDefault();
        bootbox.confirm({
            message: "{{ __('Rời khỏi cuộc đàm đạo?') }}",
            centerVertical: true,
            locale: '{{ __("vi") }}',
            closeButton: false,
            buttons: {
                confirm: {
                    label: '<i class="fas fa-check"></i> {{ __("Rời đi") }}',
                    className: 'btn-danger pulse-red'
                },
                cancel: {
                    label: '<i class="fas fa-times"></i> {{ __("Ở lại") }}',
                    className: 'btn-dark text-light'
                }
            },
            callback: function (result) {
                if (result) {
                    $.ajax({
                        url: "{{ route('chat.leave') }}",
                        type: "POST",
                        data: {
                            _token: "{{ csrf_token() }}",
                            roomCode: "{{ $roomCode }}",
                            lang: "{{ app()->getLocale() }}"
                        },
                        success: function () {
                            currentUser = "";
                            renderedMessageCount = 0;
                            $("#chatbox").empty();
                            renderGuestState();
                            initializeChat();
                            loadLog(true);
                        }
                    });
                }
            }
        });
    });
    });
})();
</script>
