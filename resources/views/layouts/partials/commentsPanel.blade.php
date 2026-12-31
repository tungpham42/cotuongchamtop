{{--
    Player comments panel: logged-in players only, with replies, likes and dislikes.
    Separate from comments.blade.php (the room chat).

    Usage:  @include('layouts.partials.commentsPanel')
    Optional: ['thread' => 'tournament:12']. Without it the thread comes from
    $roomCode, then $slug, then "general".
--}}
@auth
@php
    $pcThread = $thread
        ?? (!empty($roomCode) ? 'room:' . $roomCode : (!empty($slug) ? 'puzzle:' . $slug : 'general'));
@endphp

<section class="pc-panel" data-thread="{{ $pcThread }}" data-url="{{ route('player-comments.index', [], false) }}">
    <header class="pc-head">
        <h2 class="pc-title">{{ __('Bình luận kỳ thủ') }}</h2>
        <span class="pc-total" data-pc="total"></span>
    </header>

    <div data-pc="composer"></div>
    <p class="pc-status" data-pc="status" role="status"></p>
    <div class="pc-list" data-pc="list"></div>
    <button type="button" class="pc-more" data-pc="more" hidden>{{ __('Xem thêm bình luận') }}</button>
</section>

@once
@php
    $pcText = [
        'write' => __('Viết bình luận...'),
        'writeReply' => __('Viết câu trả lời...'),
        'post' => __('Gửi bình luận'),
        'postReply' => __('Gửi trả lời'),
        'reply' => __('Trả lời'),
        'like' => __('Thích'),
        'dislike' => __('Không thích'),
        'cancel' => __('Hủy'),
        'loading' => __('Đang tải bình luận...'),
        'empty' => __('Chưa có bình luận. Hãy mở đầu cuộc trò chuyện.'),
        'loadError' => __('Không tải được bình luận.'),
        'retry' => __('Thử lại'),
        'expired' => __('Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang.'),
        'tooFast' => __('Bạn thao tác quá nhanh. Vui lòng đợi một lát.'),
        'error' => __('Đã xảy ra lỗi. Vui lòng thử lại.'),
    ];
@endphp
<style>
    .pc-panel { margin: 1rem 0; padding: 1rem; text-align: left; color: var(--cozy-cream, #fff6e4);
        background: var(--glass-bg-dark, rgba(46, 26, 19, .92)); border: 1px solid var(--glass-border, rgba(255, 200, 97, .32));
        border-radius: var(--cozy-radius-sm, 12px); }
    .pc-head { display: flex; align-items: baseline; justify-content: space-between; gap: .5rem; margin-bottom: .75rem; }
    .pc-panel .pc-title { margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--royal-gold-light, #fff1d6); }
    .pc-total { font-variant-numeric: tabular-nums; opacity: .7; }
    .pc-panel textarea { box-sizing: border-box; display: block; width: 100%; min-height: 4.5rem; padding: .6rem .75rem; resize: vertical;
        font: inherit; font-size: 1rem; color: inherit; background: rgba(0, 0, 0, .12);
        border: 1px solid var(--glass-border, rgba(255, 200, 97, .32)); border-radius: 8px; }
    .pc-panel textarea::placeholder { color: inherit; opacity: .6; }
    .pc-form-actions { display: flex; justify-content: flex-end; gap: .5rem; margin-top: .5rem; }
    .pc-panel button { cursor: pointer; font: inherit; color: inherit; background: transparent; border: 0; border-radius: 8px; }
    .pc-panel button:disabled { opacity: .5; cursor: wait; }
    .pc-panel button:focus-visible, .pc-panel textarea:focus-visible { outline: 2px solid var(--royal-gold, #ffc861); outline-offset: 2px; }
    .pc-panel .pc-submit { padding: .4rem 1rem; font-weight: 700; color: #fff; background: #a8402c; }
    .pc-panel .pc-cancel, .pc-panel .pc-more { padding: .4rem .75rem; border: 1px solid var(--glass-border, rgba(255, 200, 97, .32)); }
    .pc-panel .pc-more { display: block; margin: .75rem auto 0; }
    .pc-panel [hidden] { display: none !important; }
    .pc-status { margin: .5rem 0; opacity: .8; }
    .pc-status:empty { display: none; }
    .pc-item { display: flex; gap: .6rem; margin-top: .9rem; }
    .pc-avatar { flex: 0 0 36px; width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }
    .pc-main { flex: 1; min-width: 0; }
    .pc-meta { display: flex; flex-wrap: wrap; align-items: baseline; column-gap: .5rem; }
    .pc-author { font-weight: 700; color: var(--royal-gold-light, #fff1d6); }
    .pc-time { font-size: .8rem; opacity: .65; }
    .pc-body { margin: .15rem 0 .25rem; white-space: pre-wrap; overflow-wrap: anywhere; }
    .pc-actions { display: flex; flex-wrap: wrap; gap: .25rem; }
    .pc-panel .pc-action { display: inline-flex; align-items: center; gap: .35rem; min-height: 32px; padding: .2rem .55rem; font-size: .85rem; }
    .pc-panel .pc-action:hover { background: rgba(255, 200, 97, .12); }
    .pc-panel .pc-action[aria-pressed="true"] { font-weight: 700; background: rgba(255, 200, 97, .22); box-shadow: inset 0 0 0 1px var(--royal-gold, #ffc861); }
    /* Thread line: shows which comment each reply answers. */
    .pc-replies { border-left: 2px solid var(--glass-border, rgba(255, 200, 97, .32)); padding-left: .75rem; }
    .pc-replies:empty { display: none; }
    @media (max-width: 420px) {
        .pc-panel { padding: .75rem; }
        .pc-replies { padding-left: .4rem; }
        .pc-replies .pc-avatar { flex-basis: 28px; width: 28px; height: 28px; }
    }
</style>
<script>
(function () {
    var T = @json($pcText);
    var MAX_DEPTH = {{ \App\Models\PlayerComment::MAX_DEPTH }};
    var LOCALE = @json(str_replace('_', '-', app()->getLocale()));
    var meta = document.querySelector('meta[name="csrf-token"]');
    var CSRF = meta ? meta.content : @json(csrf_token());

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined) { node.textContent = text; }
        return node;
    }

    function request(url, body) {
        var options = {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        };
        if (body) {
            options.method = 'POST';
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-TOKEN'] = CSRF;
            options.body = JSON.stringify(body);
        }
        return fetch(url, options).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                if (response.ok) { return data; }
                var message = T.error;
                if (response.status === 401 || response.status === 419) { message = T.expired; }
                else if (response.status === 429) { message = T.tooFast; }
                else if (response.status === 422 && data.message) { message = data.message; }
                throw new Error(message);
            });
        });
    }

    function init(panel) {
        var url = panel.dataset.url;
        var thread = panel.dataset.thread;
        var part = function (name) { return panel.querySelector('[data-pc="' + name + '"]'); };
        var list = part('list'), status = part('status'), more = part('more'), totalLabel = part('total');
        var total = 0, oldestId = null;

        function setTotal(value) {
            total = value;
            totalLabel.textContent = value ? value : '';
        }

        function buildForm(parentId, onPosted, onCancel) {
            var form = el('form', 'pc-form');
            var input = el('textarea');
            var label = parentId ? T.writeReply : T.write;
            input.maxLength = 1000;
            input.required = true;
            input.placeholder = label;
            input.setAttribute('aria-label', label);

            var actions = el('div', 'pc-form-actions');
            if (onCancel) {
                var cancel = el('button', 'pc-cancel', T.cancel);
                cancel.type = 'button';
                cancel.addEventListener('click', onCancel);
                actions.appendChild(cancel);
            }
            var submit = el('button', 'pc-submit', parentId ? T.postReply : T.post);
            submit.type = 'submit';
            actions.appendChild(submit);

            var error = el('p', 'pc-status');
            error.setAttribute('role', 'alert');
            form.append(input, actions, error);

            input.addEventListener('keydown', function (event) {
                /* Keep board keyboard shortcuts from firing while typing. */
                event.stopPropagation();
                if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                    event.preventDefault();
                    form.requestSubmit();
                }
            });

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var body = input.value.trim();
                if (!body || submit.disabled) { return; }
                submit.disabled = true;
                error.textContent = '';
                request(url, { thread: thread, body: body, parent_id: parentId })
                    .then(function (data) {
                        input.value = '';
                        setTotal(total + 1);
                        onPosted(data.comment);
                    })
                    .catch(function (failure) { error.textContent = failure.message; })
                    .finally(function () { submit.disabled = false; });
            });

            return form;
        }

        function buildComment(comment) {
            var item = el('article', 'pc-item');
            var avatar = el('img', 'pc-avatar');
            avatar.src = comment.avatar;
            avatar.alt = '';
            avatar.loading = 'lazy';

            var main = el('div', 'pc-main');
            var head = el('div', 'pc-meta');
            var time = el('time', 'pc-time', new Date(comment.created_at).toLocaleString(LOCALE, { dateStyle: 'medium', timeStyle: 'short' }));
            time.dateTime = comment.created_at;
            head.append(el('span', 'pc-author', comment.author), time);

            var actions = el('div', 'pc-actions');
            var formSlot = el('div');
            var replies = el('div', 'pc-replies');
            var buttons = {};

            function paint(state) {
                [['like', 1, state.likes], ['dislike', -1, state.dislikes]].forEach(function (row) {
                    buttons[row[0]].count.textContent = row[2];
                    buttons[row[0]].button.setAttribute('aria-pressed', state.my_reaction === row[1] ? 'true' : 'false');
                });
            }

            [['like', 1, 'fa-thumbs-up'], ['dislike', -1, 'fa-thumbs-down']].forEach(function (row) {
                var button = el('button', 'pc-action');
                button.type = 'button';
                button.title = T[row[0]];
                button.setAttribute('aria-label', T[row[0]]);
                var icon = el('i', 'fas ' + row[2]);
                icon.setAttribute('aria-hidden', 'true');
                var count = el('span');
                button.append(icon, count);
                button.addEventListener('click', function () {
                    buttons.like.button.disabled = buttons.dislike.button.disabled = true;
                    status.textContent = '';
                    request(url + '/' + comment.id + '/reaction', { value: row[1] })
                        .then(paint)
                        .catch(function (failure) { status.textContent = failure.message; })
                        .finally(function () { buttons.like.button.disabled = buttons.dislike.button.disabled = false; });
                });
                buttons[row[0]] = { button: button, count: count };
                actions.appendChild(button);
            });
            paint(comment);

            if (comment.depth < MAX_DEPTH) {
                var replyButton = el('button', 'pc-action', T.reply);
                replyButton.type = 'button';
                replyButton.addEventListener('click', function () {
                    if (!formSlot.firstChild) {
                        var close = function () { formSlot.replaceChildren(); replyButton.focus(); };
                        formSlot.appendChild(buildForm(comment.id, function (reply) {
                            replies.appendChild(buildComment(reply));
                            close();
                        }, close));
                    }
                    formSlot.querySelector('textarea').focus();
                });
                actions.appendChild(replyButton);
            }

            comment.replies.forEach(function (reply) { replies.appendChild(buildComment(reply)); });
            main.append(head, el('div', 'pc-body', comment.body), actions, formSlot, replies);
            item.append(avatar, main);
            item.dataset.id = comment.id;
            return item;
        }

        function load() {
            more.disabled = true;
            status.textContent = T.loading;
            var query = '?thread=' + encodeURIComponent(thread) + (oldestId ? '&before=' + oldestId : '');
            request(url + query)
                .then(function (data) {
                    data.comments.forEach(function (comment) {
                        /* Skip anything this player already posted during the visit. */
                        if (!list.querySelector('[data-id="' + comment.id + '"]')) {
                            list.appendChild(buildComment(comment));
                        }
                        oldestId = comment.id;
                    });
                    setTotal(data.total);
                    more.textContent = @json(__('Xem thêm bình luận'));
                    more.hidden = !data.has_more;
                    status.textContent = list.firstChild ? '' : T.empty;
                })
                .catch(function (failure) {
                    status.textContent = T.loadError + ' ' + failure.message;
                    more.textContent = T.retry;
                    more.hidden = false;
                })
                .finally(function () { more.disabled = false; });
        }

        part('composer').appendChild(buildForm(null, function (comment) {
            list.prepend(buildComment(comment));
            status.textContent = '';
        }));
        more.addEventListener('click', load);
        load();
    }

    function boot() {
        document.querySelectorAll('.pc-panel:not([data-ready])').forEach(function (panel) {
            panel.setAttribute('data-ready', '1');
            init(panel);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
@endonce
@endauth
