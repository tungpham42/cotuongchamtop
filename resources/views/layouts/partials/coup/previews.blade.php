{{-- Turns the face-down pieces of Cờ úp preview boards (data-coup-hidden) over. --}}
@once
<script src="{{ asset('js/coup.js?v=4') }}"></script>
<script src="{{ asset('js/coup-room.js?v=1') }}"></script>
<script>document.addEventListener('DOMContentLoaded', CoUpRoom.watchPreviews);</script>
@endonce
