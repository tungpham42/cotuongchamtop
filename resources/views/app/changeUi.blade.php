@extends('layouts.app')


@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-sm">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col text-left">
                            <a href="{{ localized_url('app.profile') }}" class="btn btn-danger">
                                <i class="fad fa-arrow-left"></i> {{ __('Quay lại') }}
                            </a>
                        </div>

                        <div class="col-auto text-center">
                            <i class="fas fa-palette mr-2"></i> {{ __("Thay đổi giao diện") }}
                        </div>

                        <div class="col text-right">
                            @include('layouts.partials.app.tourBtn')
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Add this block for the success message -->
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="row">

                        <div class="col-md-6 mb-4 mb-md-0">
                            <form method="POST" action="{{ localized_url('change.ui') }}">
                                @csrf

                                {{-- A theme is a bundle (board + pieces), defined in config/xq_themes.php --}}
                                @php
                                    $themeBundles = config('xq_themes.bundles', []);
                                    $defaultBundleKey = config('xq_themes.default', 'default');
                                    $currentBundleKey = $defaultBundleKey;
                                    foreach ($themeBundles as $key => $bundle) {
                                        if ($bundle['board'] === auth()->user()->board_theme && $bundle['pieces'] === auth()->user()->pieces_theme) {
                                            $currentBundleKey = $key;
                                            break;
                                        }
                                    }
                                @endphp
                                <div class="form-group">
                                    <label for="theme_bundle" class="font-weight-bold"><i class="fas fa-palette text-muted"></i> {{ __("themes.heading") }}</label>
                                    <select data-step="1" data-intro="{{ __("themes.choose") }}" class="form-control form-control-lg @if($errors->has('board_theme') || $errors->has('pieces_theme')) is-invalid @endif" id="theme_bundle">
                                        @foreach ($themeBundles as $key => $bundle)
                                            <option value="{{ $key }}" data-board="{{ $bundle['board'] }}" data-pieces="{{ $bundle['pieces'] }}" @selected($key === $currentBundleKey)>{{ __("themes.names.{$key}") }}</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="board_theme" id="board_theme" value="{{ $themeBundles[$currentBundleKey]['board'] }}">
                                    <input type="hidden" name="pieces_theme" id="pieces_theme" value="{{ $themeBundles[$currentBundleKey]['pieces'] }}">
                                </div>

                                <button data-step="2" data-intro="{{ __("Ấn vào đây để đổi giao diện") }}" type="submit" class="btn btn-lg btn-danger mt-3 w-100">
                                    <i class="fad fa-palette"></i> {{ __("Đổi giao diện") }}
                                </button>
                            </form>
                        </div>

                        <div class="col-md-6 d-flex flex-column align-items-center justify-content-center rounded p-4">
                            <h6 class="mb-3 font-weight-bold text-light">{{ __("Xem trước giao diện") }}</h6>

                            <div id="ui-preview-board" class="shadow-sm" style="width: 100%; max-width: 280px; aspect-ratio: 9/10; min-height: 310px; position: relative; background-size: 100% 100%; background-repeat: no-repeat; background-position: center; transition: background-image 0.3s ease; border-radius: 4px;">
                                <img id="ui-preview-piece-red" alt="Tướng Đỏ" style="position: absolute; bottom: 0; left: 50%; width: 11%; transform: translateX(-50%); opacity: 0; transition: opacity 0.2s ease; filter: drop-shadow(0 2px 3px rgba(0,0,0,0.4));">
                                <img id="ui-preview-piece-black" alt="Tướng Đen" style="position: absolute; top: 0; left: 50%; width: 11%; transform: translateX(-50%); opacity: 0; transition: opacity 0.2s ease; filter: drop-shadow(0 2px 3px rgba(0,0,0,0.4));">
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Safely resolve the base path for images using Laravel's asset helper
        const imgBaseUrl = "{{ asset('img') }}";

        // DOM Elements
        const bundleSelect = document.getElementById('theme_bundle');
        const boardInput = document.getElementById('board_theme');
        const piecesInput = document.getElementById('pieces_theme');
        const previewBoard = document.getElementById('ui-preview-board');
        const previewPieceRed = document.getElementById('ui-preview-piece-red');
        const previewPieceBlack = document.getElementById('ui-preview-piece-black');

        function updatePreview() {
            const option = bundleSelect.options[bundleSelect.selectedIndex];
            const selectedBoard = option.dataset.board;
            const selectedPiece = option.dataset.pieces;

            // Submit the bundle as its board + pieces pair
            boardInput.value = selectedBoard;
            piecesInput.value = selectedPiece;

            // Reset opacity to 0 before loading new assets for a smooth transition
            previewPieceRed.style.opacity = 0;
            previewPieceBlack.style.opacity = 0;

            // Update Board Background
            previewBoard.style.backgroundImage = `url('${imgBaseUrl}/xiangqiboards/${selectedBoard}.svg')`;

            // Update Pieces
            previewPieceRed.src = `${imgBaseUrl}/xiangqipieces/${selectedPiece}/rK.svg`;
            previewPieceBlack.src = `${imgBaseUrl}/xiangqipieces/${selectedPiece}/bK.svg`;
        }

        // Only fade pieces in once they have successfully loaded
        previewPieceRed.onload = () => previewPieceRed.style.opacity = 1;
        previewPieceBlack.onload = () => previewPieceBlack.style.opacity = 1;

        // Keep pieces hidden if the asset cannot be found
        previewPieceRed.onerror = () => previewPieceRed.style.opacity = 0;
        previewPieceBlack.onerror = () => previewPieceBlack.style.opacity = 0;

        // Listen for user changes
        bundleSelect.addEventListener('change', updatePreview);

        // Initialize preview on page load
        updatePreview();
    });
</script>
@endsection
