@extends('layouts.gamelayout')

@section('og_image')
@include('layouts.partials.ai.ogImageUrl')
@endsection

@section('aboveBoard')
    @php
        $actionMap = [
            '1' => 'tập chơi',
            '2' => 'thư giãn',
            '3' => 'chơi',
            '4' => 'đấu',
            '5' => 'đấu trí',
            '8' => 'khiêu chiến',
        ];

        $action = $actionMap[$level ?? '3'] ?? 'chơi';
    @endphp

    @if(isset($level) && $level == '8')
        @php
            $gmBundles = config('xq_themes.bundles', []);
            $gmDefaultPieces = $gmBundles[config('xq_themes.default', 'default')]['pieces'] ?? 'cozy';
        @endphp
        {{-- GRANDMASTER BANNER (theme-aware) --}}
        <style>
            @property --gm-angle { syntax: "<angle>"; inherits: false; initial-value: 0deg; }

            .gm-banner {
                position: relative;
                isolation: isolate;
                display: flex;
                align-items: center;
                gap: 18px;
                max-width: 580px;
                margin: .75rem auto .5rem;
                padding: 18px 22px 18px 18px;
                border-radius: 22px;
                overflow: hidden;
                color: var(--xq-cream);
                background:
                    radial-gradient(420px 170px at 0% 0%, rgba(var(--xq-ember-rgb), .38), transparent 70%),
                    radial-gradient(360px 150px at 100% 100%, rgba(var(--xq-glow-rgb), .24), transparent 70%),
                    linear-gradient(135deg, rgba(var(--xq-primary-rgb), .96), rgba(var(--xq-surface-deep-rgb), .98));
                box-shadow:
                    0 16px 38px rgba(var(--xq-shadow-rgb), .6),
                    0 0 30px rgba(var(--xq-glow-rgb), .3),
                    inset 0 1px 0 rgba(var(--xq-sheen-rgb), .35);
                animation: gmEnter .7s var(--cozy-spring, cubic-bezier(.34, 1.56, .64, 1)) both;
            }

            /* animated gold rim: static hairline + a light that travels around it */
            .gm-banner::before {
                content: "";
                position: absolute;
                inset: 0;
                padding: 2px;
                border-radius: inherit;
                background:
                    conic-gradient(from var(--gm-angle),
                        transparent 0 55%,
                        rgb(var(--xq-rim-rgb)) 74%,
                        var(--xq-accent-hi) 84%,
                        transparent 100%),
                    linear-gradient(rgba(var(--xq-rim-rgb), .5), rgba(var(--xq-rim-rgb), .5));
                -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
                -webkit-mask-composite: xor;
                mask: linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0);
                mask-composite: exclude;
                animation: gmSpin 5s linear infinite;
                pointer-events: none;
                z-index: 2;
            }

            /* soft light sweep across the card */
            .gm-banner::after {
                content: "";
                position: absolute;
                top: 0; bottom: 0; left: -60%;
                width: 35%;
                background: linear-gradient(100deg, transparent, rgba(var(--xq-sheen-rgb), .22), transparent);
                transform: skewX(-20deg);
                animation: gmSweep 6s ease-in-out infinite;
                pointer-events: none;
                z-index: 1;
            }

            .gm-watermark {
                position: absolute;
                right: -8px; bottom: -22px;
                font-size: 130px;
                color: rgba(var(--xq-accent-rgb), .08);
                transform: rotate(-12deg);
                pointer-events: none;
                z-index: 0;
            }

            /* king medallion */
            .gm-seal {
                position: relative;
                flex: 0 0 auto;
                width: 78px; height: 78px;
                display: grid;
                place-items: center;
                border-radius: 50%;
                background: radial-gradient(circle at 32% 25%, rgb(var(--xq-sheen-rgb)), rgb(var(--xq-glow-a-rgb)) 75%);
                box-shadow:
                    0 0 0 2px rgba(var(--xq-sheen-rgb), .75),
                    0 0 24px rgba(var(--xq-glow-rgb), .7),
                    0 8px 16px rgba(var(--xq-shadow-rgb), .55);
                z-index: 3;
                animation: gmPulse 2.8s ease-in-out infinite alternate;
            }
            .gm-seal::before { /* theme aura ring */
                content: "";
                position: absolute;
                inset: -14px;
                background: var(--xq-fx-aura) center / contain no-repeat;
                opacity: .9;
                animation: gmSpin 14s linear infinite reverse;
                pointer-events: none;
            }
            .gm-king {
                position: relative;
                width: 54px; height: 54px;
                background: url("{{ asset('img/xiangqipieces/' . $gmDefaultPieces . '/rK.svg') }}") center / contain no-repeat;
                filter: drop-shadow(0 3px 4px rgba(var(--xq-shadow-deep-rgb), .6));
                animation: gmFloat 3.2s ease-in-out infinite;
            }
            /* the General of <html data-pieces-theme>, one rule per bundle in config/xq_themes.php */
            @foreach($gmBundles as $gmBundle)
            html[data-pieces-theme="{{ $gmBundle['pieces'] }}"] .gm-king {
                background-image: url("{{ asset('img/xiangqipieces/' . $gmBundle['pieces'] . '/rK.svg') }}");
            }
            @endforeach

            .gm-body { position: relative; min-width: 0; z-index: 3; }

            .gm-eyebrow {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                padding: 3px 11px;
                border-radius: 999px;
                font-size: .68rem;
                font-weight: 800;
                letter-spacing: .16em;
                text-transform: uppercase;
                color: var(--xq-ink);
                background: linear-gradient(180deg, var(--xq-accent-hi), var(--xq-accent-lo));
                box-shadow: 0 4px 10px rgba(var(--xq-accent-lo-rgb), .4), inset 0 1px 0 rgba(255, 255, 255, .6);
            }

            .gm-banner .gm-title {
                margin: 6px 0 2px;
                font-size: clamp(1.35rem, 5vw, 1.9rem);
                font-weight: 800;
                line-height: 1.1;
                letter-spacing: .06em;
                text-transform: uppercase;
                color: transparent;
                background: linear-gradient(100deg,
                    var(--xq-accent-lo) 0%, var(--xq-accent-hi) 30%,
                    var(--xq-highlight) 50%,
                    var(--xq-accent-hi) 70%, var(--xq-accent-lo) 100%) 0 0 / 220% 100%;
                -webkit-background-clip: text;
                background-clip: text;
                text-shadow: none;
                filter: drop-shadow(0 2px 8px rgba(var(--xq-shadow-rgb), .7));
                animation: gmShine 4.5s linear infinite;
            }

            .gm-sub {
                margin: 0;
                font-size: .88rem;
                line-height: 1.4;
                color: rgba(var(--xq-cream-rgb), .88);
                text-shadow: 0 1px 6px rgba(var(--xq-shadow-rgb), .6);
            }

            /* rising embers */
            .gm-ember {
                position: absolute;
                bottom: -6px;
                left: var(--x);
                width: var(--s, 4px); height: var(--s, 4px);
                border-radius: 50%;
                background: var(--xq-accent-hi);
                box-shadow: 0 0 8px 2px rgba(var(--xq-glow-rgb), .8);
                opacity: 0;
                animation: gmEmber 4.2s ease-in infinite var(--d, 0s);
                pointer-events: none;
                z-index: 1;
            }

            @keyframes gmEnter { from { opacity: 0; transform: translateY(-14px) scale(.96); } to { opacity: 1; transform: none; } }
            @keyframes gmSpin  { to { --gm-angle: 360deg; transform: none; } }
            @keyframes gmSweep { 0%, 55% { left: -60%; } 100% { left: 140%; } }
            @keyframes gmShine { to { background-position: -220% 0; } }
            @keyframes gmFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-3px); } }
            @keyframes gmPulse {
                from { box-shadow: 0 0 0 2px rgba(var(--xq-sheen-rgb), .7), 0 0 14px rgba(var(--xq-glow-rgb), .45), 0 8px 16px rgba(var(--xq-shadow-rgb), .55); }
                to   { box-shadow: 0 0 0 2px rgba(var(--xq-sheen-rgb), .9), 0 0 30px rgba(var(--xq-glow-rgb), .9),  0 8px 16px rgba(var(--xq-shadow-rgb), .55); }
            }
            @keyframes gmEmber {
                0%   { opacity: 0; transform: translateY(0) scale(1); }
                15%  { opacity: .9; }
                100% { opacity: 0; transform: translateY(-90px) translateX(12px) scale(.3); }
            }

            /* the ring animation must also work where @property is unsupported */
            @supports not (background: paint(x)) {
                .gm-banner::before { animation-name: gmSpin; }
            }

            @media (max-width: 479.98px) {
                .gm-banner { gap: 12px; padding: 14px 14px 14px 12px; border-radius: 18px; }
                .gm-seal { width: 62px; height: 62px; }
                .gm-king { width: 42px; height: 42px; }
                .gm-sub { font-size: .8rem; }
                .gm-watermark { font-size: 100px; }
            }

            @media (prefers-reduced-motion: reduce) {
                .gm-banner, .gm-banner::before, .gm-banner::after,
                .gm-seal, .gm-seal::before, .gm-king, .gm-title, .gm-ember { animation: none !important; }
                .gm-ember { display: none; }
            }
        </style>

        <div class="gm-banner">
            <i class="fas fa-crown gm-watermark" aria-hidden="true"></i>
            <span class="gm-ember" style="--x:14%;--d:0s"></span>
            <span class="gm-ember" style="--x:34%;--d:1.2s;--s:3px"></span>
            <span class="gm-ember" style="--x:58%;--d:2.1s;--s:5px"></span>
            <span class="gm-ember" style="--x:78%;--d:.7s;--s:3px"></span>
            <span class="gm-ember" style="--x:90%;--d:2.9s"></span>

            <div class="gm-seal">
                <span class="gm-king" role="img" aria-label="{{ __('Đại Kiện Tướng') }}"></span>
            </div>

            <div class="gm-body">
                <span class="gm-eyebrow"><i class="fas fa-crown" aria-hidden="true"></i> {{ __("Cấp độ") }}</span>
                <h4 class="gm-title">{{ __("Đại Kiện Tướng") }}</h4>
                <p class="gm-sub">{{ __("Bạn đang khiêu chiến với đối thủ mạnh nhất.") }}</p>
            </div>
        </div>
    @else
        {{-- STANDARD AI UI --}}
        <h5 class="text-center my-1" data-toggle="tooltip" data-placement="top" title="{{ __("Cấp độ") }}: {{ __($levelTxt) }}">{{ __('Bạn đang') }} {{ __($action) }} {{ __('với máy') }}<span id="puzzle-title"></span></h5>
    @endif
    @include('layouts.partials.ai.gameStatus')
@endsection

@section('rightSide')
    @include('layouts.partials.ai.panelTop')
    @include('layouts.partials.ai.levelDropdown', [
        'routePrefix' => 'ai',
        'buttonLabel' => __("Chọn cấp độ máy"),
        'withMaster'  => true,
    ])
    @include('layouts.partials.ai.hostControls')
@endsection

@section('belowContent')
    @include('layouts.partials.ai.controlButtons', [
        'firstStep' => 2,
        'resetStep' => 4,
        'secondary' => [
            'step'  => 5,
            'intro' => 'Nơi luyện tập với chính mình nhé',
            'class' => 'w-25 btn btn-dark btn-lg showPromotion',
            'href'  => url('/' . __('choi-mot-minh')),
            'icon'  => 'fa-user',
            'label' => __("Một mình"),
        ],
    ])

    @include('layouts.partials.kypho')

    @include('layouts.partials.ai.gameScript', [
        'startFen'  => 'start',
        'level'     => $level ?? 3,
        'autoStart' => (isset($computerStarts) && $computerStarts) ? ['delay' => 1000, 'ifBlackToMove' => false] : null,
    ])
    @if(isset($level) && $level != '8')
        @include('layouts.partials.ai.gameLists')
    @endif
    @include('layouts.partials.commentsPanel', ['location' => $pageKey])
@endsection
