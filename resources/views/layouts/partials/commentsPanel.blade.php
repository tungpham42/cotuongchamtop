{{-- Comments panel: logged-in players only, 3 levels of replies, like / dislike.
     @include('layouts.partials.commentsPanel', ['location' => 'ai.hardest'])
     @include('layouts.partials.commentsPanel', ['location' => 'puzzle.rating', 'locationId' => $puzzle->slug])
     Allowed locations: config/comments_panel.php --}}
@auth
<section class="xqc w-100 px-3 my-4" data-comments-panel
         data-location="{{ $location }}"
         data-location-id="{{ $locationId ?? '' }}"
         data-url="{{ route('comments-panel.index', [], false) }}"
         data-token="{{ csrf_token() }}"
         aria-label="{{ __('Bình luận kỳ thủ') }}">
    <div class="xqc__box">
        <h2 class="xqc__title">{{ __('Bình luận kỳ thủ') }} <span class="xqc__total"></span></h2>

        <form class="xqc__form">
            <textarea class="xqc__input" rows="3" maxlength="1000" required
                      placeholder="{{ __('Viết bình luận...') }}" aria-label="{{ __('Viết bình luận...') }}"></textarea>
            <div class="xqc__actions">
                <button type="submit" class="xqc__send">{{ __('Gửi bình luận') }}</button>
            </div>
        </form>

        <p class="xqc__status" role="status" aria-live="polite"></p>
        <ul class="xqc__list"></ul>
        <button type="button" class="xqc__more" hidden>{{ __('Xem thêm bình luận') }}</button>
    </div>
</section>

@once
<style>
    .xqc { text-align: left; }
    .xqc__box {
        max-width: 760px; margin: 0 auto; padding: 1rem; border-radius: 8px; color: #f6efe2;
        background: rgba(var(--xq-surface-rgb, 43, 29, 20), .94);
        border: 1px solid rgba(var(--xq-accent-rgb, 214, 158, 66), .45);
    }
    .xqc__title { font-size: 1.15rem; margin: 0 0 .75rem; color: inherit; }
    .xqc__total { opacity: .65; font-weight: 400; }
    .xqc__input {
        display: block; width: 100%; resize: vertical; padding: .6rem .75rem; border-radius: 6px;
        color: inherit; background: rgba(0, 0, 0, .28); border: 1px solid rgba(255, 255, 255, .22);
    }
    .xqc__input::placeholder { color: rgba(246, 239, 226, .6); }
    .xqc__actions { display: flex; justify-content: flex-end; gap: .5rem; margin-top: .5rem; }
    .xqc button { font: inherit; cursor: pointer; border-radius: 6px; }
    .xqc button:disabled { opacity: .5; cursor: wait; }
    .xqc button:focus-visible, .xqc__input:focus-visible { outline: 2px solid var(--xq-accent, #d69e42); outline-offset: 2px; }
    .xqc__send { padding: .35rem 1rem; border: 0; color: #fff; background: #b3261e; }
    .xqc__status { margin: .75rem 0 0; opacity: .8; }
    .xqc__status:empty { display: none; }
    .xqc__list, .xqc__replies { list-style: none; margin: 0; padding: 0; }
    .xqc__replies { margin-left: 1rem; padding-left: .75rem; border-left: 2px solid rgba(var(--xq-accent-rgb, 214, 158, 66), .4); }
    .xqc__item { margin-top: .9rem; }
    .xqc__head { display: flex; align-items: center; gap: .5rem; }
    .xqc__avatar { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; flex: none; }
    .xqc__author { font-weight: 600; overflow-wrap: anywhere; }
    .xqc__time { font-size: .8rem; opacity: .65; }
    .xqc__body { margin: .35rem 0; white-space: pre-wrap; overflow-wrap: anywhere; }
    .xqc__tools { display: flex; flex-wrap: wrap; gap: .25rem; }
    .xqc__tool, .xqc__more, .xqc__cancel { padding: .2rem .6rem; color: inherit; background: transparent; border: 1px solid transparent; }
    .xqc__tool:hover, .xqc__more:hover, .xqc__cancel:hover { border-color: rgba(255, 255, 255, .3); }
    .xqc__tool[aria-pressed="true"] { border-color: var(--xq-accent, #d69e42); background: rgba(var(--xq-accent-rgb, 214, 158, 66), .25); }
    .xqc__more { display: block; margin: .9rem auto 0; }
    .xqc__more[hidden] { display: none; }
    @media (max-width: 480px) { .xqc__replies { margin-left: .25rem; padding-left: .5rem; } }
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
        var page = { location: root.dataset.location, location_id: root.dataset.locationId };

        function say(message) { status.textContent = message || ''; }

        function setTotal(value) {
            total = value;
            totalLabel.textContent = '(' + value + ')';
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
                replies.append(render(reply));
            });
            input.focus();
        }

        function render(comment) {
            var item = el('li', 'xqc__item');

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
            var like = button('xqc__tool');
            var dislike = button('xqc__tool');
            var problem = el('p', 'xqc__status');
            problem.setAttribute('role', 'alert');

            function paint(state) {
                like.textContent = '👍 ' + state.likes;
                dislike.textContent = '👎 ' + state.dislikes;
                like.setAttribute('aria-label', T.like + ': ' + state.likes);
                dislike.setAttribute('aria-label', T.dislike + ': ' + state.dislikes);
                like.setAttribute('aria-pressed', state.my_reaction === 1);
                dislike.setAttribute('aria-pressed', state.my_reaction === -1);
            }

            function react(value) {
                like.disabled = dislike.disabled = true;
                problem.textContent = '';
                request(root.dataset.url + '/' + comment.id + '/reaction', { value: value })
                    .then(paint)
                    .catch(function (error) { problem.textContent = error.message; })
                    .then(function () { like.disabled = dislike.disabled = false; });
            }

            like.title = T.like;
            dislike.title = T.dislike;
            like.addEventListener('click', function () { react(1); });
            dislike.addEventListener('click', function () { react(-1); });
            paint(comment);
            tools.append(like, dislike);

            var replies = el('ul', 'xqc__replies');
            if (comment.depth < MAX_DEPTH) {
                tools.append(button('xqc__tool', T.reply, function () { openReply(comment, item, replies); }));
            }

            item.append(head, el('p', 'xqc__body', comment.body), tools, problem, replies);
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
                })
                .catch(function (error) {
                    say(T.loadError + ' ' + (error.message === T.error ? '' : error.message));
                    status.append(' ', button('xqc__tool', T.retry, load));
                })
                .then(function () { more.disabled = false; });
        }

        send(root.querySelector('.xqc__form'), null, function (comment) {
            var item = render(comment);
            item.dataset.id = comment.id;
            list.prepend(item);
            say('');
        });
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
@endauth
