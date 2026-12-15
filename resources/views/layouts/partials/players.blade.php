@php
    $isFiltered = isset($_GET['loai']) && in_array($_GET['loai'], ['van-da-dau', 'van-dau', 'co-the', 'the-co']);
    $playerCollection = $isFiltered ? $firstPagePlayers : $players;
    $shouldDisplay = $playerCollection->total() > 0 && ($isFiltered || Request::get('page') <= ceil($players->total() / max($players->perPage(), 1)));
@endphp

@if($shouldDisplay)
@include('layouts.partials.xqCards')
@once
<style>
/* Online players — compact leaderboard. Surfaces follow the --xq-* theme tokens;
   only the top-3 medal colours are fixed. */
.xq-arena{background:transparent}
.xq-arena__anchor{display:block;scroll-margin-top:80px}
.xq-arena__head{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem .75rem;margin:0 0 .9rem;font-size:1.05rem;font-weight:700;line-height:1.3;color:var(--xq-cream,#fff6e4);text-shadow:0 2px 12px rgba(var(--xq-shadow-rgb,18,7,4),.8)}
.xq-arena__count{display:inline-flex;align-items:center;gap:.5rem;font-size:2.6rem;font-weight:900;line-height:1;font-variant-numeric:tabular-nums;color:var(--xq-accent-hi,#ffd98a);text-shadow:0 0 24px rgba(var(--xq-glow-rgb,255,190,90),.65)}
.xq-arena__live{width:.6rem;height:.6rem;border-radius:50%;background:#3ddc84;animation:xq-arena-live 1.6s ease-out infinite}
.xq-arena__join{display:inline-flex;align-items:center;gap:.4rem;padding:.45rem 1.05rem;border-radius:999px;font-size:.85rem;font-weight:800;text-shadow:none;text-transform:uppercase;letter-spacing:.06em;color:var(--xq-surface-deep,#1f110c)!important;text-decoration:none!important;background:linear-gradient(135deg,var(--xq-accent-hi,#ffd98a),var(--xq-accent-lo,#f0a93e));box-shadow:0 6px 18px rgba(var(--xq-accent-rgb,255,200,97),.35);transition:transform .18s,box-shadow .18s}
.xq-arena__join:hover,.xq-arena__join:focus-visible{transform:translateY(-2px);box-shadow:0 10px 24px rgba(var(--xq-accent-rgb,255,200,97),.55)}

.xq-arena__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,19rem),1fr));gap:.55rem;margin:0;padding:0;list-style:none}
.xq-p{--xq-medal:transparent;position:relative;display:flex;align-items:center;gap:.65rem;min-width:0;padding:.55rem .6rem .55rem .5rem;overflow:hidden;isolation:isolate;border-radius:14px;color:var(--xq-cream,#fff6e4);background:linear-gradient(120deg,rgba(var(--xq-surface-hi-rgb,62,34,25),.93),rgba(var(--xq-surface-deep-rgb,31,17,12),.96));border:1px solid rgba(var(--xq-accent-rgb,255,200,97),.18);transition:transform .2s,border-color .2s,box-shadow .2s}
.xq-p:hover,.xq-p:focus-within{transform:translateY(-3px);border-color:rgba(var(--xq-accent-rgb,255,200,97),.75);box-shadow:0 10px 26px rgba(var(--xq-shadow-rgb,18,7,4),.55),0 0 22px rgba(var(--xq-glow-rgb,255,190,90),.25)}
.xq-p--1{--xq-medal:#ffd54a}
.xq-p--2{--xq-medal:#dbe4f0}
.xq-p--3{--xq-medal:#eb9a58}
.xq-p--top{border-color:var(--xq-medal);box-shadow:0 0 18px -4px var(--xq-medal),inset 4px 0 0 var(--xq-medal)}
.xq-p--top:hover,.xq-p--top:focus-within{border-color:var(--xq-medal);box-shadow:0 10px 26px -6px var(--xq-medal),inset 4px 0 0 var(--xq-medal)}
.xq-p--1::after{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background:linear-gradient(110deg,transparent 38%,rgba(255,213,74,.28) 50%,transparent 62%);transform:translateX(-100%);animation:xq-arena-sheen 3.6s ease-in-out infinite}
.xq-p.is-me{background:linear-gradient(120deg,rgba(var(--xq-primary-rgb,168,64,44),.95),rgba(var(--xq-surface-deep-rgb,31,17,12),.96))}
.xq-p__rank{display:grid;place-items:center;flex:none;min-width:1.9rem;height:1.9rem;padding:0 .25rem;border-radius:9px;font-size:.9rem;font-weight:900;font-variant-numeric:tabular-nums;color:rgba(var(--xq-cream-rgb,255,246,228),.6)}
.xq-p--top .xq-p__rank{color:#1b1005;background:var(--xq-medal)}

/* renderPlayerName() prints: status dot, &nbsp;, avatar, &nbsp;, link. */
.xq-p__id{position:relative;display:flex;align-items:center;flex:1 1 auto;min-width:0;font-size:0}
.xq-p__id .user-status-indicator{position:absolute;z-index:11;top:-4px;left:34px;font-size:.6rem;line-height:1}
.xq-p__id .avatar-frame{flex:none;margin-right:.7rem}
.xq-p__id>a{flex:1 1 auto;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:1rem;font-weight:700;line-height:1.5;color:var(--xq-cream,#fff6e4)!important}

.xq-p__elo{display:flex;flex-direction:column;align-items:flex-end;flex:none;line-height:1}
.xq-p__elo b{font-size:1.2rem;font-weight:900;font-variant-numeric:tabular-nums;color:var(--xq-accent,#ffc861)}
.xq-p--top .xq-p__elo b{color:var(--xq-medal)}
.xq-p__elo small{margin-top:.15rem;font-size:.6rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:rgba(var(--xq-cream-rgb,255,246,228),.55)}
.xq-p__go{display:grid;place-items:center;flex:none;width:2.5rem;height:2.5rem;border-radius:12px}
a.xq-p__go{color:var(--xq-cream,#fff6e4)!important;text-decoration:none!important;background:linear-gradient(135deg,var(--xq-primary-light,#ee7a5f),var(--xq-crimson,#8a1515));box-shadow:inset 0 1px 0 rgba(255,255,255,.25);transition:transform .18s,box-shadow .18s}
a.xq-p__go:hover,a.xq-p__go:focus-visible{transform:scale(1.1) rotate(-6deg);box-shadow:0 0 0 3px rgba(var(--xq-accent-rgb,255,200,97),.45)}

.xq-arena nav{margin:.9rem 0 0!important}
.xq-arena .pagination{flex-wrap:wrap;justify-content:center;gap:.3rem;margin:0}
.xq-arena .page-item .page-link{min-width:2.25rem;margin:0;padding:.45rem .7rem;text-align:center;font-size:.85rem;line-height:1.3;border-radius:999px!important;color:var(--xq-cream,#fff6e4)!important;background:rgba(var(--xq-surface-deep-rgb,31,17,12),.9)!important;border:1px solid rgba(var(--xq-accent-rgb,255,200,97),.25)}
.xq-arena .page-item a.page-link:hover{border-color:var(--xq-accent,#ffc861)}
.xq-arena .page-item.active .page-link{font-weight:900;color:var(--xq-surface-deep,#1f110c)!important;background:var(--xq-accent,#ffc861)!important;border-color:var(--xq-accent,#ffc861)}
.xq-arena .page-item.disabled{background:transparent!important}
.xq-arena .page-item.disabled .page-link{opacity:.45}

@keyframes xq-arena-live{0%{box-shadow:0 0 0 0 rgba(61,220,132,.7)}100%{box-shadow:0 0 0 .55rem rgba(61,220,132,0)}}
@keyframes xq-arena-sheen{0%,55%{transform:translateX(-100%)}100%{transform:translateX(100%)}}
@media (max-width:420px){.xq-p{gap:.5rem}.xq-arena__count{font-size:2.1rem}}
@media (prefers-reduced-motion:reduce){.xq-arena__live,.xq-p--1::after{animation:none}.xq-p,.xq-p__go,.xq-arena__join{transition:none!important}.xq-p:hover,a.xq-p__go:hover{transform:none}}
</style>
@endonce
<span class="xq-arena__anchor" id="ky-thu"></span>
<div class="container-fluid puzzles px-0 pb-4 mb-3 xq-arena">
    <div class="container mx-auto px-3">
        <h2 class="xq-arena__head">
            <span class="xq-arena__count"><span class="xq-arena__live" aria-hidden="true"></span>{{ $playerCollection->total() }}</span>
            <span>{{ __("kỳ thủ đang hoạt động, mời bạn") }}</span>
            <a class="xq-arena__join showPromotion" href="{{ localized_url('register') }}">{{ __("tham gia") }} <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </h2>

        <ol class="xq-arena__grid">
            @foreach($playerCollection as $player)
            @php($rank = $playerCollection->firstItem() + $loop->index)
            <li class="xq-p xq-rise {{ $rank <= 3 ? 'xq-p--top xq-p--' . $rank : '' }} {{ auth()->id() == $player->id ? 'is-me' : '' }}" style="--xq-i: {{ $loop->index }};">
                <span class="xq-p__rank">{{ $rank }}</span>
                <div class="xq-p__id" title="{{ $player->name }}">{!! $userPresenter->renderPlayerName($player->id, false, true) !!}</div>
                <div class="xq-p__elo">
                    <b>{!! $userPresenter->renderElo($player->id) !!}</b>
                    <small>Elo</small>
                </div>
                @if (!auth()->check())
                    <a class="xq-p__go" href="{{ localized_url('login') }}" title="{{ __('Thách đấu') }}" aria-label="{{ __('Thách đấu') }} {{ $player->name }}">
                        <i class="fas fa-swords" aria-hidden="true"></i>
                    </a>
                @elseif (auth()->id() != $player->id)
                    <a class="xq-p__go" href="javascript:compete({{ $player->id }});" title="{{ __('Thách đấu') }}" aria-label="{{ __('Thách đấu') }} {{ $player->name }}">
                        <i class="fas fa-swords" aria-hidden="true"></i>
                    </a>
                @else
                    <span class="xq-p__go" aria-hidden="true"></span>
                @endif
            </li>
            @endforeach
        </ol>

        {{ $playerCollection->links('vendor.pagination.playerVi') }}
    </div>
</div>

@if (auth()->check())
<script>

async function compete(guestId) {
    // Dynamically generate a unique room code per call (32-character hex)
    const maPhong = Array.from(crypto.getRandomValues(new Uint8Array(16)))
        .map(b => b.toString(16).padStart(2, '0'))
        .join('');

    try {
        // 1. Check room code availability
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

        // 2. Prompt user for room name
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

        // User cancelled the prompt
        if (roomName === null) return;

        // Validation check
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

        // 3. Create the room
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

        // 4. Send email notification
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

        // 5. Redirect to the newly created room
        window.location.href = '{{ url(__('/phong/')) }}' + '/' + maPhong;

    } catch (error) {
        console.error('An error occurred during compete execution:', error);
    }
}
</script>
@endif
@endif
