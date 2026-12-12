{{-- Normal / Cờ úp tabs above a room list. The open tab lives in ?variant= so pagination keeps it. --}}
@php $coupTab = hidden_pieces_tab(); @endphp
<style>
    .xq-variant-tabs { border-bottom: 1px solid rgba(212, 175, 55, 0.3); }
    .xq-variant-tabs .nav-link { color: inherit; font-weight: 700; border-width: 0 0 3px; border-style: solid; border-color: transparent; }
    .xq-variant-tabs .nav-link:hover { border-color: rgba(212, 175, 55, 0.5); }
    .xq-variant-tabs .nav-link.active { color: #d4af37; background: rgba(212, 175, 55, 0.12); border-color: #d4af37; }
</style>
<nav id="result-board" class="nav nav-tabs nav-justified xq-variant-tabs">
    <a class="nav-item nav-link {{ $coupTab ? '' : 'active' }}" @if (!$coupTab) aria-current="page" @endif
        href="{{ request()->fullUrlWithQuery(['variant' => null, 'page' => null]) }}#result-board">
        <i class="fas fa-chess-board"></i> {{ __('Cờ tướng') }}
    </a>
    <a class="nav-item nav-link {{ $coupTab ? 'active' : '' }}" @if ($coupTab) aria-current="page" @endif
        href="{{ request()->fullUrlWithQuery(['variant' => 'coup', 'page' => null]) }}#result-board">
        <i class="fas fa-question"></i> {{ __('Cờ úp') }}
    </a>
</nav>
