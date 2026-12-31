@extends('layouts.admin')

@section('title', 'Bình luận #' . $comment->id)

@section('content')
    <div class="max-w-3xl space-y-4">
        <a href="{{ route('admin.comments.index') }}" class="text-sm text-slate-500 hover:text-indigo-700">
            <i class="fa-solid fa-arrow-left mr-1"></i> Danh sách bình luận
        </a>

        <div class="bg-white rounded-2xl shadow-soft border border-slate-100 p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                <div>
                    <span class="font-bold text-slate-900">{{ $comment->user->name }}</span>
                    <span class="text-xs text-slate-400">{{ $comment->user->email }}</span>
                </div>
                <div class="text-xs text-slate-400">{{ $comment->created_at->format('d/m/Y H:i') }}</div>
            </div>

            <p class="text-slate-700 whitespace-pre-line break-words">{{ $comment->body }}</p>

            <dl class="mt-4 text-sm text-slate-500 space-y-1">
                <div>Trang: {{ $locations[$comment->location] ?? $comment->location }}
                    @if ($comment->location_id !== '') <span class="text-slate-400 break-all">({{ $comment->location_id }})</span> @endif
                </div>
                <div>Ngôn ngữ: {{ $locales[$comment->locale] ?? $comment->locale }}</div>
                <div>👍 {{ $comment->likes_count }} · 👎 {{ $comment->dislikes_count }} · 💬 {{ $comment->replies_count }}</div>
                @if ($comment->parent)
                    <div>Trả lời cho:
                        <a href="{{ route('admin.comments.show', $comment->parent) }}" class="text-indigo-700">{{ $comment->parent->user->name }}: {{ Str::limit($comment->parent->body, 80) }}</a>
                    </div>
                @endif
            </dl>

            <div class="mt-5 flex flex-wrap items-center gap-3 text-sm font-semibold">
                @if ($comment->depth < \App\Models\PanelComment::MAX_DEPTH)
                    <a href="{{ route('admin.comments.create', ['parent_id' => $comment->id]) }}" class="px-4 py-2 rounded-xl bg-emerald-600 text-white">Trả lời</a>
                @endif
                <a href="{{ route('admin.comments.edit', $comment) }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700">Sửa</a>
                @if ($pageUrl)
                    <a href="{{ $pageUrl }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700">Xem trên trang</a>
                @endif
                <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}" onsubmit="return confirm('Xóa bình luận này cùng toàn bộ trả lời?');">
                    @csrf @method('DELETE')
                    <input type="hidden" name="to_index" value="1">
                    <button class="px-4 py-2 rounded-xl bg-rose-50 text-rose-600">Xóa</button>
                </form>
            </div>
        </div>

        @foreach ($replies as $reply)
            <div class="ml-6 bg-white rounded-2xl border border-slate-100 p-4 text-sm">
                <div class="flex justify-between gap-2 mb-1">
                    <span class="font-semibold text-slate-800">{{ $reply->user->name }}</span>
                    <span class="text-xs text-slate-400">{{ $reply->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <p class="text-slate-600 whitespace-pre-line break-words">{{ $reply->body }}</p>
                <div class="mt-2 flex items-center gap-3">
                    <span class="text-slate-400">👍 {{ $reply->likes_count }} · 👎 {{ $reply->dislikes_count }} · 💬 {{ $reply->replies_count }}</span>
                    <a href="{{ route('admin.comments.show', $reply) }}" class="text-indigo-700">Xem</a>
                    <a href="{{ route('admin.comments.edit', $reply) }}" class="text-slate-600">Sửa</a>
                    <form method="POST" action="{{ route('admin.comments.destroy', $reply) }}" onsubmit="return confirm('Xóa trả lời này cùng các trả lời bên dưới?');">
                        @csrf @method('DELETE')
                        <button class="text-rose-600">Xóa</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endsection
