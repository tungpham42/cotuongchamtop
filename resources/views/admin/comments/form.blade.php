@extends('layouts.admin')

@section('title', $comment->exists ? 'Sửa bình luận' : ($parent ? 'Trả lời bình luận' : 'Thêm bình luận'))

@section('content')
    <div class="max-w-2xl bg-white rounded-2xl shadow-soft border border-slate-100 p-6">
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        @if ($parent)
            <div class="mb-4 rounded-xl bg-slate-50 border border-slate-100 px-4 py-3 text-sm">
                <div class="font-semibold text-slate-700">Trả lời {{ $parent->user->name }}</div>
                <div class="text-slate-500 whitespace-pre-line break-words">{{ $parent->body }}</div>
            </div>
        @endif

        <form method="POST" action="{{ $comment->exists ? route('admin.comments.update', $comment) : route('admin.comments.store') }}" class="space-y-4">
            @csrf
            @if ($comment->exists)
                @method('PUT')
                <p class="text-sm text-slate-500">
                    Người viết: <strong>{{ $comment->user->name }}</strong> · Trang: {{ $locations[$comment->location] ?? $comment->location }} · Ngôn ngữ: {{ $locales[$comment->locale] ?? $comment->locale }}
                </p>
            @else
                <p class="text-sm text-slate-500">Bình luận sẽ được đăng bằng tài khoản <strong>{{ auth()->user()->name }}</strong>.</p>

                @if ($parent)
                    <input type="hidden" name="parent_id" value="{{ $parent->id }}">
                @else
                    <label class="block">
                        <span class="text-sm font-semibold text-slate-700">Ngôn ngữ</span>
                        <select name="locale" required class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                            @foreach ($locales as $key => $label)
                                <option value="{{ $key }}" @selected(old('locale', config('locales.default', 'vi')) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold text-slate-700">Trang</span>
                        <select name="location" required class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                            @foreach ($locations as $key => $label)
                                <option value="{{ $key }}" @selected(old('location') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold text-slate-700">Mã mục</span>
                        <input type="text" name="location_id" value="{{ old('location_id') }}" maxlength="191"
                               class="mt-1 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                        <span class="text-xs text-slate-400">Chỉ cần cho “Kỷ lục cờ thế” (slug thế cờ) và “Giải cờ thế với máy” (mã SHA1 của FEN).</span>
                    </label>
                @endif
            @endif

            <label class="block">
                <span class="text-sm font-semibold text-slate-700">Nội dung</span>
                <textarea name="body" rows="6" maxlength="1000" required
                          class="mt-1 w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">{{ old('body', $comment->body) }}</textarea>
            </label>

            <div class="flex gap-3">
                <button class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500">Lưu</button>
                <a href="{{ $comment->exists ? route('admin.comments.show', $comment) : route('admin.comments.index') }}"
                   class="px-5 py-2.5 rounded-xl bg-slate-100 text-sm font-semibold text-slate-600">Hủy</a>
            </div>
        </form>
    </div>
@endsection
