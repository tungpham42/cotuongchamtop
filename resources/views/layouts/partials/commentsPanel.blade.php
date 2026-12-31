{{-- Comments panel: everyone reads; logged-in players comment, reply and react. 3 levels of replies.
     @include('layouts.partials.commentsPanel', ['location' => 'ai.hardest'])
     @include('layouts.partials.commentsPanel', ['location' => 'puzzle.rating', 'locationId' => $puzzle->slug])
     Allowed locations: config/comments_panel.php
     Every language of a page has its own thread (app()->getLocale()).
     Colours follow <html data-board-theme> and the artwork follows <html data-pieces-theme>
     (tokens: common/criticalCSS). --}}
@php
    $loginQuery = ['to' => request()->getRequestUri(), 'locale' => app()->getLocale()];
    $loginUrl = route('comments-panel.login', $loginQuery, false);
    $registerUrl = route('comments-panel.login', $loginQuery + ['register' => 1], false);
@endphp
<section id="xq-comments" class="xqc w-100 px-3 my-4" data-comments-panel
         data-locale="{{ app()->getLocale() }}"
         data-location="{{ $location }}"
         data-location-id="{{ $locationId ?? '' }}"
         data-url="{{ route('comments-panel.index', [], false) }}"
         data-auth="{{ auth()->check() ? 1 : 0 }}"
         @auth data-token="{{ csrf_token() }}" @else data-login="{{ $loginUrl }}" @endauth
         aria-label="{{ __('Bình luận kỳ thủ') }}">
    <div class="xqc__box">
        <header class="xqc__banner">
            <span class="xqc__piece xqc__piece--red" aria-hidden="true"></span>
            <div class="xqc__heading">
                <h2 class="xqc__title">{{ __('Bình luận kỳ thủ') }} <span class="xqc__total"></span></h2>
                <p class="xqc__sub">{{ __('Góp một nước cờ vào cuộc bàn luận') }}</p>
            </div>
            <span class="xqc__piece xqc__piece--black" aria-hidden="true"></span>
        </header>

        <div class="xqc__content">
            @auth
                <form class="xqc__form xqc__form--main">
                    <textarea class="xqc__input" rows="3" maxlength="1000" required
                              placeholder="{{ __('Viết bình luận...') }}" aria-label="{{ __('Viết bình luận...') }}"></textarea>
                    <div class="xqc__actions">
                        <span class="xqc__hint">{{ __('Ctrl + Enter để gửi') }}</span>
                        <span class="xqc__count" aria-hidden="true">0/1000</span>
                        <button type="submit" class="xqc__send">{{ __('Gửi bình luận') }}</button>
                    </div>
                </form>
            @else
                <div class="xqc__gate">
                    <p class="xqc__gate-text">{{ __('Ai cũng đọc được. Đăng nhập để bình luận, trả lời, thích hoặc không thích.') }}</p>
                    <div class="xqc__gate-actions">
                        <a class="xqc__send" href="{{ $loginUrl }}" rel="nofollow">{{ __('Đăng nhập để bình luận') }}</a>
                        <a class="xqc__alt" href="{{ $registerUrl }}" rel="nofollow">{{ __('Đăng ký') }}</a>
                    </div>
                </div>
            @endauth

            <p class="xqc__status" role="status" aria-live="polite"></p>
            <ul class="xqc__list"></ul>
            <button type="button" class="xqc__more" hidden>{{ __('Xem thêm bình luận') }}</button>
        </div>
    </div>
</section>

@once
<style>
    .xqc { text-align: left; scroll-margin-top: 90px; }
    .xqc *, .xqc *::before, .xqc *::after { box-sizing: border-box; }
    .xqc__box {
        --xqc-accent: var(--xq-accent, #ffc861);
        --xqc-accent-rgb: var(--xq-accent-rgb, 255, 200, 97);
        --xqc-paper: var(--xq-paper, #f7e7c6);
        --xqc-ink: var(--xq-ink, #3a1f14);
        --xqc-ink-rgb: var(--xq-ink-rgb, 58, 31, 20);
        --xqc-text: var(--xq-cream, #fff6e4);
        max-width: 780px; margin: 0 auto; border-radius: 18px; color: var(--xqc-text);
        background: linear-gradient(180deg, var(--xq-surface-hi, #3e2219), var(--xq-surface-lo, #25130d));
        border: 2px solid var(--xqc-accent);
        box-shadow: 0 0 0 5px var(--xq-surface-deep, #1f110c), 0 0 0 6px rgba(var(--xqc-accent-rgb), .45),
                    0 18px 40px rgba(var(--xq-shadow-rgb, 18, 7, 4), .6);
    }

    /* Signboard: the two Generals of the player's piece set face each other across the title. */
    .xqc__banner {
        position: relative; isolation: isolate; overflow: hidden; border-radius: 16px 16px 0 0;
        display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: .75rem;
        padding: 1.1rem 1.25rem; text-align: center;
        background: radial-gradient(120% 140% at 50% 0%, var(--xq-primary-mid, #b4422e), var(--xq-surface-deep, #1f110c) 85%);
        border-bottom: 2px solid var(--xqc-accent);
    }
    /* The board's own motif, the same one the room signboards use. */
    .xqc__banner::before {
        content: ""; position: absolute; inset: 0; z-index: -1; background: var(--xqc-accent); opacity: .13;
        -webkit-mask: var(--xq-plate-motif) 0 0 / 46px 46px repeat; mask: var(--xq-plate-motif) 0 0 / 46px 46px repeat;
    }
    .xqc__piece {
        width: 64px; height: 64px; background: var(--xqc-red) center / contain no-repeat;
        filter: var(--xq-piece-filter); animation: xqc-place .55s cubic-bezier(.2, 1.5, .4, 1) both;
    }
    .xqc__piece--black { background-image: var(--xqc-black); animation-delay: .18s; }
    @keyframes xqc-place { from { opacity: 0; transform: translateY(-16px) scale(1.25); } }
    .xqc .xqc__title {
        margin: 0; font-size: clamp(1.15rem, 4vw, 1.6rem); line-height: 1.25; text-transform: none; letter-spacing: 0;
        color: var(--xq-highlight, #fff1d6) !important; text-shadow: 0 2px 4px rgba(0, 0, 0, .65);
    }
    .xqc__total {
        display: inline-block; min-width: 1.9em; padding: 0 .5em; border-radius: 999px; vertical-align: middle;
        font-size: .65em; line-height: 1.7; text-align: center; text-shadow: none;
        color: var(--xqc-ink); background: var(--xqc-accent);
    }
    .xqc__total:empty { display: none; }
    .xqc__sub { margin: .25rem 0 0; font-size: .9rem; opacity: .85; }
    .xqc__content { padding: 1.1rem 1.25rem 1.25rem; }

    /* Buttons and links */
    .xqc button { font-family: inherit; line-height: 1.4; cursor: pointer; }
    .xqc button:disabled { opacity: .5; cursor: wait; }
    .xqc button:focus-visible, .xqc a:focus-visible, .xqc__input:focus-visible { outline: 3px solid var(--xqc-accent); outline-offset: 2px; }
    .xqc .xqc__send {
        display: inline-block; padding: .55rem 1.3rem; border: 0; border-radius: 999px; font-weight: 700; font-size: .95rem;
        text-align: center; text-decoration: none; color: var(--xqc-ink);
        background: linear-gradient(180deg, var(--xq-accent-hi, #ffd98a), var(--xq-accent-lo, #f0a93e));
        box-shadow: 0 4px 0 rgba(0, 0, 0, .4); transition: transform .12s, box-shadow .12s, filter .12s;
    }
    .xqc .xqc__send:hover { filter: brightness(1.08); color: var(--xqc-ink); text-decoration: none; }
    .xqc .xqc__send:active { transform: translateY(3px); box-shadow: 0 1px 0 rgba(0, 0, 0, .4); }

    /* Composer and guest invitation */
    .xqc__input {
        display: block; width: 100%; resize: vertical; padding: .75rem .9rem; border-radius: 12px; font: inherit;
        color: var(--xqc-ink); background: var(--xqc-paper); border: 2px solid rgba(var(--xqc-accent-rgb), .7);
    }
    .xqc__input::placeholder { color: rgba(var(--xqc-ink-rgb), .7); }
    .xqc__actions { display: flex; flex-wrap: wrap; justify-content: flex-end; align-items: center; gap: .75rem; margin-top: .65rem; }
    .xqc__hint { margin-right: auto; font-size: .8rem; opacity: .7; }
    .xqc__count { font-size: .8rem; opacity: .75; font-variant-numeric: tabular-nums; }
    @media (hover: none) { .xqc__hint { visibility: hidden; } }
    .xqc__gate {
        padding: 1rem; border-radius: 12px; text-align: center;
        background: rgba(var(--xqc-accent-rgb), .1); border: 2px dashed rgba(var(--xqc-accent-rgb), .65);
    }
    .xqc__gate-text { margin: 0 0 .85rem; }
    .xqc__gate-actions { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: .9rem; }
    .xqc a.xqc__alt { color: var(--xqc-accent); font-weight: 600; text-decoration: underline; }

    /* Thread: each comment is a paper slip, replies hang from an accent line. */
    .xqc__status { margin: .9rem 0 0; text-align: center; opacity: .9; }
    .xqc__status:empty { display: none; }
    .xqc__list, .xqc__replies { list-style: none; margin: 0; padding: 0; }
    .xqc__replies { margin-left: 1.1rem; padding-left: .9rem; border-left: 2px solid rgba(var(--xqc-accent-rgb), .5); }
    .xqc__item { margin-top: .9rem; }
    .xqc__card {
        padding: .75rem .9rem .6rem; border-radius: 4px 14px 14px 14px;
        color: var(--xqc-ink); background: var(--xqc-paper); box-shadow: 0 4px 10px rgba(0, 0, 0, .3);
    }
    .xqc__item--new > .xqc__card { animation: xqc-stamp .6s ease-out; }
    @keyframes xqc-stamp { from { transform: scale(1.04); box-shadow: 0 0 0 5px var(--xqc-accent); } }
    .xqc__head { display: flex; align-items: center; gap: .6rem; }
    .xqc__avatar {
        width: 38px; height: 38px; flex: none; border-radius: 50%; object-fit: cover;
        border: 2px solid var(--xqc-paper); box-shadow: 0 0 0 2px var(--xq-primary, #a8402c);
    }
    .xqc__author { font-weight: 700; overflow-wrap: anywhere; }
    .xqc__time { margin-left: auto; font-size: .78rem; opacity: .75; white-space: nowrap; }
    .xqc__body { margin: .55rem 0; white-space: pre-wrap; overflow-wrap: anywhere; }
    .xqc__tools { display: flex; flex-wrap: wrap; gap: .4rem; }
    .xqc .xqc__tool {
        display: inline-flex; align-items: center; gap: .35rem; min-height: 32px; padding: .15rem .75rem;
        border-radius: 999px; font-size: .85rem; text-decoration: none; cursor: pointer;
        color: var(--xqc-ink); background: transparent; border: 1px solid rgba(var(--xqc-ink-rgb), .3);
    }
    .xqc .xqc__tool:hover { color: var(--xqc-ink); background: rgba(var(--xqc-ink-rgb), .09); text-decoration: none; }
    .xqc .xqc__tool[aria-pressed="true"] { color: var(--xqc-paper); background: var(--xqc-ink); border-color: var(--xqc-ink); }
    .xqc__tool--pop > span { animation: xqc-pop .4s ease-out; }
    @keyframes xqc-pop { 50% { transform: scale(1.6) rotate(-10deg); } }
    .xqc__card .xqc__status { color: var(--xqc-ink); }
    .xqc__replies > .xqc__item > .xqc__card { box-shadow: 0 2px 6px rgba(0, 0, 0, .25); }
    .xqc__item > .xqc__form { margin: .65rem 0 0 1.1rem; }
    .xqc__status .xqc__tool { color: var(--xqc-text); border-color: var(--xqc-accent); }
    .xqc__status .xqc__tool:hover { color: var(--xqc-text); }
    .xqc .xqc__cancel, .xqc .xqc__more {
        padding: .45rem 1.1rem; border-radius: 999px; color: var(--xqc-text); background: transparent;
        border: 1px solid rgba(var(--xqc-accent-rgb), .6);
    }
    .xqc .xqc__cancel:hover, .xqc .xqc__more:hover { background: rgba(var(--xqc-accent-rgb), .18); }
    .xqc .xqc__more { display: block; margin: 1rem auto 0; }
    .xqc .xqc__more[hidden] { display: none; }

    @media (max-width: 480px) {
        .xqc__banner { padding: .9rem .75rem; gap: .5rem; }
        .xqc__piece { width: 44px; height: 44px; }
        .xqc__content { padding: .9rem .75rem 1rem; }
        .xqc__replies { margin-left: .25rem; padding-left: .55rem; }
        .xqc__head { flex-wrap: wrap; }
    }
    @media (prefers-reduced-motion: reduce) { .xqc * { animation: none !important; transition: none !important; } }

    /* The Generals for each piece set; the default set first as the fallback. */
    .xqc { --xqc-red: url("{{ asset('img/xiangqipieces/cozy/rK.svg') }}"); --xqc-black: url("{{ asset('img/xiangqipieces/cozy/bK.svg') }}"); }
@foreach (glob(public_path('img/xiangqipieces/*'), GLOB_ONLYDIR) ?: [] as $dir)
    html[data-pieces-theme="{{ basename($dir) }}"] .xqc { --xqc-red: url("{{ asset('img/xiangqipieces/' . basename($dir) . '/rK.svg') }}"); --xqc-black: url("{{ asset('img/xiangqipieces/' . basename($dir) . '/bK.svg') }}"); }
@endforeach
</style>
<script>
(function () {
    var T = {{ \Illuminate\Support\Js::from([
        'like' => __('Thích'),
        'dislike' => __('Không thích'),
        'reply' => __('Trả lời'),
        'cancel' => __('Hủy'),
        'replyPlaceholder' => __('Viết câu trả lời...'),
        'sendReply' => __('Gửi trả lời'),
        'loading' => __('Đang tải bình luận...'),
        'empty' => __('Chưa có bình luận. Hãy mở đầu cuộc trò chuyện.'),
        'loadError' => __('Không tải được bình luận.'),
        'retry' => __('Thử lại'),
        'expired' => __('Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang.'),
        'tooFast' => __('Bạn thao tác quá nhanh. Vui lòng đợi một lát.'),
        'error' => __('Đã xảy ra lỗi. Vui lòng thử lại.'),
        'loginReply' => __('Đăng nhập để bình luận'),
    ]) }};
    var MAX_DEPTH = {{ \App\Models\PanelComment::MAX_DEPTH }};
    var LANG = document.documentElement.lang || 'vi';

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function button(className, text, onClick) {
        var node = el('button', className, text);
        node.type = 'button';
        if (onClick) node.addEventListener('click', onClick);
        return node;
    }

    function timeAgo(iso) {
        var seconds = (new Date(iso) - Date.now()) / 1000;
        var units = [['year', 31536000], ['month', 2592000], ['day', 86400], ['hour', 3600], ['minute', 60]];
        try {
            var format = new Intl.RelativeTimeFormat(LANG, { numeric: 'auto' });
            for (var i = 0; i < units.length; i++) {
                if (Math.abs(seconds) >= units[i][1]) return format.format(Math.round(seconds / units[i][1]), units[i][0]);
            }
            return format.format(0, 'second');
        } catch (e) {
            return new Date(iso).toLocaleString();
        }
    }

    function init(root) {
        var list = root.querySelector('.xqc__list');
        var status = root.querySelector('.xqc__status');
        var more = root.querySelector('.xqc__more');
        var totalLabel = root.querySelector('.xqc__total');
        var total = 0;
        var oldestId = null;
        var signedIn = root.dataset.auth === '1';
        var loginUrl = root.dataset.login;
        var page = { locale: root.dataset.locale, location: root.dataset.location, location_id: root.dataset.locationId };

        function say(message) { status.textContent = message || ''; }

        function setTotal(value) {
            total = value;
            totalLabel.textContent = value;
        }

        function request(url, body) {
            var options = { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
            if (body) {
                options.method = 'POST';
                options.headers['Content-Type'] = 'application/json';
                options.headers['X-CSRF-TOKEN'] = root.dataset.token;
                options.body = JSON.stringify(body);
            }
            return fetch(url, options).then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (data) {
                    if (response.ok) return data;
                    var message = T.error;
                    if (response.status === 401 || response.status === 419) message = T.expired;
                    else if (response.status === 429) message = T.tooFast;
                    else if (response.status === 422 && data.message) message = data.message;
                    throw new Error(message);
                });
            });
        }

        function send(form, parentId, done) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var input = form.querySelector('textarea');
                var submit = form.querySelector('[type="submit"]');
                if (submit.disabled || !input.value.trim()) return;
                submit.disabled = true;
                say('');
                request(root.dataset.url, Object.assign({ body: input.value, parent_id: parentId }, page))
                    .then(function (data) {
                        input.value = '';
                        form.dispatchEvent(new Event('input'));
                        setTotal(total + 1);
                        done(data.comment);
                    })
                    .catch(function (error) {
                        /* Show the reason next to the form that failed; the typed text stays. */
                        var note = form.querySelector('.xqc__status') || form.appendChild(el('p', 'xqc__status'));
                        note.setAttribute('role', 'alert');
                        note.textContent = error.message;
                    })
                    .then(function () { submit.disabled = false; });
            });
            form.addEventListener('input', function () {
                var count = form.querySelector('.xqc__count');
                if (count) count.textContent = form.querySelector('textarea').value.length + '/1000';
                var note = form.querySelector('.xqc__status');
                if (note) note.textContent = '';
            });
            form.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                    event.preventDefault();
                    form.requestSubmit();
                }
            });
        }

        function openReply(comment, item, replies) {
            var existing = item.querySelector(':scope > form');
            if (existing) { existing.querySelector('textarea').focus(); return; }

            var form = el('form', 'xqc__form');
            var input = el('textarea', 'xqc__input');
            input.rows = 2;
            input.maxLength = 1000;
            input.required = true;
            input.placeholder = T.replyPlaceholder;
            input.setAttribute('aria-label', T.replyPlaceholder + ' ' + comment.author);

            var actions = el('div', 'xqc__actions');
            var submit = el('button', 'xqc__send', T.sendReply);
            submit.type = 'submit';
            actions.append(button('xqc__cancel', T.cancel, function () { form.remove(); }), submit);
            form.append(input, actions);
            item.insertBefore(form, replies);

            send(form, comment.id, function (reply) {
                form.remove();
                var added = render(reply);
                added.classList.add('xqc__item--new');
                replies.append(added);
            });
            input.focus();
        }

        /* Guests get links to the login page wherever a player gets a button. */
        function loginLink(text, label) {
            var link = el('a', 'xqc__tool');
            link.href = loginUrl;
            link.rel = 'nofollow';
            link.title = T.loginReply;
            if (text !== undefined) link.textContent = text;
            link.setAttribute('aria-label', (label || text) + '. ' + T.loginReply);
            return link;
        }

        function count(node, icon, number) {
            node.replaceChildren(el('span', '', icon), ' ' + number);
            node.firstChild.setAttribute('aria-hidden', 'true');
        }

        function render(comment) {
            var item = el('li', 'xqc__item');
            var card = el('div', 'xqc__card');

            var head = el('div', 'xqc__head');
            var avatar = el('img', 'xqc__avatar');
            avatar.src = comment.avatar;
            avatar.alt = '';
            avatar.loading = 'lazy';
            var time = el('time', 'xqc__time', timeAgo(comment.created_at));
            time.dateTime = comment.created_at;
            time.title = new Date(comment.created_at).toLocaleString(LANG);
            head.append(avatar, el('span', 'xqc__author', comment.author), time);

            var tools = el('div', 'xqc__tools');
            var problem = el('p', 'xqc__status');
            problem.setAttribute('role', 'alert');
            var replies = el('ul', 'xqc__replies');
            var canReply = comment.depth < MAX_DEPTH;

            if (signedIn) {
                var like = button('xqc__tool');
                var dislike = button('xqc__tool');

                var paint = function (state) {
                    count(like, '👍', state.likes);
                    count(dislike, '👎', state.dislikes);
                    like.setAttribute('aria-label', T.like + ': ' + state.likes);
                    dislike.setAttribute('aria-label', T.dislike + ': ' + state.dislikes);
                    like.setAttribute('aria-pressed', state.my_reaction === 1);
                    dislike.setAttribute('aria-pressed', state.my_reaction === -1);
                };

                var react = function (value, pressed) {
                    like.disabled = dislike.disabled = true;
                    problem.textContent = '';
                    request(root.dataset.url + '/' + comment.id + '/reaction', { value: value })
                        .then(function (state) {
                            paint(state);
                            pressed.classList.toggle('xqc__tool--pop', state.my_reaction === value);
                        })
                        .catch(function (error) { problem.textContent = error.message; })
                        .then(function () { like.disabled = dislike.disabled = false; });
                };

                like.title = T.like;
                dislike.title = T.dislike;
                like.addEventListener('click', function () { react(1, like); });
                dislike.addEventListener('click', function () { react(-1, dislike); });
                paint(comment);
                tools.append(like, dislike);
                if (canReply) {
                    tools.append(button('xqc__tool', T.reply, function () { openReply(comment, item, replies); }));
                }
            } else {
                var likes = loginLink(undefined, T.like + ': ' + comment.likes);
                var dislikes = loginLink(undefined, T.dislike + ': ' + comment.dislikes);
                count(likes, '👍', comment.likes);
                count(dislikes, '👎', comment.dislikes);
                tools.append(likes, dislikes);
                if (canReply) tools.append(loginLink(T.reply));
            }

            card.append(head, el('p', 'xqc__body', comment.body), tools, problem);
            item.append(card, replies);
            comment.replies.forEach(function (reply) { replies.append(render(reply)); });

            return item;
        }

        function load() {
            var query = new URLSearchParams(page);
            if (oldestId) query.set('before', oldestId);
            more.disabled = true;
            say(T.loading);

            request(root.dataset.url + '?' + query)
                .then(function (data) {
                    data.comments.forEach(function (comment) {
                        /* A comment posted while this was loading is already on screen. */
                        if (!list.querySelector(':scope > [data-id="' + comment.id + '"]')) {
                            var item = render(comment);
                            item.dataset.id = comment.id;
                            list.append(item);
                        }
                        oldestId = comment.id;
                    });
                    setTotal(data.total);
                    more.hidden = !data.has_more;
                    say(list.children.length ? '' : T.empty);
                    /* Back from the login page: the thread has its height now, so land on it. */
                    if (location.hash === '#xq-comments' && query.get('before') === null) root.scrollIntoView();
                })
                .catch(function (error) {
                    say(T.loadError + ' ' + (error.message === T.error ? '' : error.message));
                    status.append(' ', button('xqc__tool', T.retry, load));
                })
                .then(function () { more.disabled = false; });
        }

        if (signedIn) {
            send(root.querySelector('.xqc__form--main'), null, function (comment) {
                var item = render(comment);
                item.classList.add('xqc__item--new');
                item.dataset.id = comment.id;
                list.prepend(item);
                say('');
            });
        }
        more.addEventListener('click', load);
        load();
    }

    function start() {
        document.querySelectorAll('[data-comments-panel]').forEach(init);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
</script>
@endonce
