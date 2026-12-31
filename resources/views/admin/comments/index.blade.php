@extends('layouts.admin')

@section('title', 'Bình luận')

@section('content')
    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        @foreach (['Tổng bình luận' => $stats['total'], 'Hôm nay' => $stats['today'], 'Trả lời' => $stats['replies']] as $label => $value)
            <div class="bg-white rounded-2xl shadow-soft border border-slate-100 px-5 py-4">
                <div class="text-xs font-semibold uppercase text-slate-400">{{ $label }}</div>
                <div class="text-2xl font-extrabold text-slate-900">{{ number_format($value) }}</div>
            </div>
        @endforeach
    </div>

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <form method="GET" action="{{ route('admin.comments.index') }}" class="flex flex-wrap gap-2">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nội dung, tên, email"
                   class="w-64 max-w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
<select name="locale" aria-label="Ngôn ngữ" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                <option value="">Tất cả ngôn ngữ</option>
                @foreach ($locales as $key => $label)
                    <option value="{{ $key }}" @selected($filters['locale'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="location" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                <option value="">Tất cả trang</option>
                @foreach ($locations as $key => $label)
                    <option value="{{ $key }}" @selected($filters['location'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="type" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                <option value="">Tất cả loại</option>
                <option value="root" @selected($filters['type'] === 'root')>Bình luận gốc</option>
                <option value="reply" @selected($filters['type'] === 'reply')>Trả lời</option>
            </select>
            @if ($filters['location_id'] !== '')
                <input type="hidden" name="location_id" value="{{ $filters['location_id'] }}">
            @endif
            <button class="px-4 py-2.5 rounded-xl bg-slate-200 text-sm font-semibold">Lọc</button>
            <a href="{{ route('admin.comments.index') }}" class="px-3 py-2.5 text-sm text-slate-500">Bỏ lọc</a>
        </form>
        <a href="{{ route('admin.comments.create') }}" class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500 text-center">
            <i class="fa-solid fa-plus mr-1"></i> Thêm bình luận
        </a>
    </div>

    <form id="bulkForm" method="POST" action="{{ route('admin.comments.bulk-destroy') }}" class="mb-3"
          onsubmit="return confirm('Xóa các bình luận đã chọn cùng toàn bộ trả lời?');">
        @csrf @method('DELETE')
        <button id="bulkButton" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold disabled:opacity-40" disabled>
            Xóa mục đã chọn (<span id="bulkCount">0</span>)
        </button>
    </form>

    <div class="bg-white rounded-2xl shadow-soft border border-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-slate-500">
                    <tr>
                        <th class="px-5 py-3"><input type="checkbox" id="checkAll" aria-label="Chọn tất cả"></th>
                        <th class="px-5 py-3">Người viết</th>
                        <th class="px-5 py-3">Nội dung</th>
                        <th class="px-5 py-3">Trang</th>
                        <th class="px-5 py-3">Tương tác</th>
                        <th class="px-5 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($comments as $comment)
                        <tr>
                            <td class="px-5 py-4 align-top">
                                <input type="checkbox" name="ids[]" value="{{ $comment->id }}" form="bulkForm" class="row-check" aria-label="Chọn bình luận #{{ $comment->id }}">
                            </td>
                            <td class="px-5 py-4 align-top whitespace-nowrap">
                                <div class="font-semibold text-slate-800">{{ $comment->user->name }}</div>
                                <div class="text-xs text-slate-400">{{ $comment->created_at->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="px-5 py-4 align-top min-w-[16rem] max-w-md">
                                @if ($comment->parent)
                                    <div class="text-xs text-slate-400 mb-1">
                                        <i class="fa-solid fa-reply mr-1"></i>
                                        <a href="{{ route('admin.comments.show', $comment->parent) }}" class="hover:underline">Trả lời {{ $comment->parent->user->name }}</a>
                                    </div>
                                @endif
                                <a href="{{ route('admin.comments.show', $comment) }}" class="text-slate-700 hover:text-indigo-700 break-words">{{ Str::limit($comment->body, 140) }}</a>
                            </td>
                            <td class="px-5 py-4 align-top">
                                <a href="{{ route('admin.comments.index', ['locale' => $comment->locale, 'location' => $comment->location, 'location_id' => $comment->location_id]) }}" class="text-indigo-700">
                                    {{ $locations[$comment->location] ?? $comment->location }}
                                </a>
                                <div class="text-xs font-semibold text-slate-500">{{ $locales[$comment->locale] ?? $comment->locale }}</div>
                                @if ($comment->location_id !== '')
                                    <div class="text-xs text-slate-400">{{ Str::limit($comment->location_id, 30) }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-top whitespace-nowrap text-slate-500">
                                👍 {{ $comment->likes_count }} · 👎 {{ $comment->dislikes_count }} · 💬 {{ $comment->replies_count }}
                            </td>
                            <td class="px-5 py-4 align-top">
                                <div class="flex justify-end items-center gap-3 whitespace-nowrap">
                                    @if ($comment->depth < \App\Models\PanelComment::MAX_DEPTH)
                                        <a href="{{ route('admin.comments.create', ['parent_id' => $comment->id]) }}" class="text-emerald-600">Trả lời</a>
                                    @endif
                                    <a href="{{ route('admin.comments.edit', $comment) }}" class="text-slate-600">Sửa</a>
                                    <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}" onsubmit="return confirm('Xóa bình luận này cùng toàn bộ trả lời?');">
                                        @csrf @method('DELETE')
                                        <button class="text-rose-600">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">Không có bình luận nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($comments->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $comments->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const all = document.getElementById('checkAll');
        const rows = Array.from(document.querySelectorAll('.row-check'));

        const refresh = () => {
            const count = rows.filter((box) => box.checked).length;
            document.getElementById('bulkCount').textContent = count;
            document.getElementById('bulkButton').disabled = count === 0;
            all.checked = count > 0 && count === rows.length;
        };

        all.addEventListener('change', () => {
            rows.forEach((box) => { box.checked = all.checked; });
            refresh();
        });
        rows.forEach((box) => box.addEventListener('change', refresh));
        refresh();
    })();
</script>
@endpush
