<?php

namespace App\Http\Controllers;

use App\Models\PanelComment;
use App\Models\PanelCommentReaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin CRUD for the comments panel (table panel_comments). */
class AdminCommentController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim($request->string('q')->toString()),
            'locale' => $request->string('locale')->toString(),
            'location' => $request->string('location')->toString(),
            'location_id' => $request->string('location_id')->toString(),
            'type' => $request->string('type')->toString(),
        ];

        $comments = $this->withStats(PanelComment::query())
            ->with(['user', 'parent.user'])
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('body', 'like', "%{$filters['q']}%")
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('name', 'like', "%{$filters['q']}%")
                    ->orWhere('email', 'like', "%{$filters['q']}%"))))
            ->when($filters['locale'] !== '', fn (Builder $query) => $query->where('locale', $filters['locale']))
            ->when($filters['location'] !== '', fn (Builder $query) => $query->where('location', $filters['location']))
            ->when($filters['location_id'] !== '', fn (Builder $query) => $query->where('location_id', $filters['location_id']))
            ->when($filters['type'] === 'root', fn (Builder $query) => $query->whereNull('parent_id'))
            ->when($filters['type'] === 'reply', fn (Builder $query) => $query->whereNotNull('parent_id'))
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $stats = [
            'total' => PanelComment::count(),
            'today' => PanelComment::where('created_at', '>=', today())->count(),
            'replies' => PanelComment::whereNotNull('parent_id')->count(),
        ];

        return view('admin.comments.index', [
            'comments' => $comments,
            'filters' => $filters,
            'stats' => $stats,
            'locations' => $this->locations(),
            'locales' => config('locales.labels', []),
        ]);
    }

    /** New comment, or a reply when ?parent_id= is given. */
    public function create(Request $request): View
    {
        $parent = $request->filled('parent_id')
            ? PanelComment::with('user')->findOrFail($request->integer('parent_id'))
            : null;

        abort_if($parent && $parent->depth >= PanelComment::MAX_DEPTH, 404);

        return view('admin.comments.form', [
            'comment' => new PanelComment(),
            'parent' => $parent,
            'locations' => $this->locations(),
            'locales' => config('locales.labels', []),
        ]);
    }

    /** The comment is posted under the signed-in admin's account. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer', 'exists:panel_comments,id'],
        ]);

        $parent = empty($data['parent_id']) ? null : PanelComment::findOrFail($data['parent_id']);

        if ($parent) {
            if ($parent->depth >= PanelComment::MAX_DEPTH) {
                return back()->withInput()->withErrors(['body' => 'Không thể trả lời bình luận này.']);
            }

            // A reply always stays in its parent's thread.
            [$locale, $location, $locationId] = [$parent->locale, $parent->location, $parent->location_id];
        } else {
            $locations = config('comments_panel.locations', []);
            $locale = $request->validate([
                'locale' => ['required', 'string', Rule::in(config('locales.supported', []))],
            ])['locale'];
            $location = $request->validate([
                'location' => ['required', 'string', Rule::in(array_keys($locations))],
            ])['location'];
            $locationId = $locations[$location]
                ? $request->validate(['location_id' => ['required', 'string', 'max:191']])['location_id']
                : '';
        }

        $comment = PanelComment::create([
            'locale' => $locale,
            'location' => $location,
            'location_id' => $locationId,
            'user_id' => $request->user()->id,
            'parent_id' => $parent?->id,
            'depth' => $parent ? $parent->depth + 1 : 1,
            'body' => $data['body'],
        ]);

        return redirect()->route('admin.comments.show', $comment)->with('success', 'Đã thêm bình luận.');
    }

    public function show(PanelComment $comment): View
    {
        $comment = $this->withStats(PanelComment::query())
            ->with(['user', 'parent.user'])
            ->findOrFail($comment->id);

        $replies = $this->withStats($comment->replies()->getQuery())->with('user')->orderBy('id')->get();

        return view('admin.comments.show', [
            'comment' => $comment,
            'replies' => $replies,
            'locations' => $this->locations(),
            'locales' => config('locales.labels', []),
            'pageUrl' => $this->pageUrl($comment),
        ]);
    }

    public function edit(PanelComment $comment): View
    {
        return view('admin.comments.form', [
            'comment' => $comment->load('user'),
            'parent' => $comment->parent()->with('user')->first(),
            'locations' => $this->locations(),
            'locales' => config('locales.labels', []),
        ]);
    }

    /** Only the text can change: moving a comment would split its thread. */
    public function update(Request $request, PanelComment $comment): RedirectResponse
    {
        $comment->update($request->validate(['body' => ['required', 'string', 'max:1000']]));

        return redirect()->route('admin.comments.show', $comment)->with('success', 'Đã cập nhật bình luận.');
    }

    /** Replies and reactions go with it (cascading foreign keys). */
    public function destroy(Request $request, PanelComment $comment): RedirectResponse
    {
        $comment->delete();

        // From the list, stay on the same page and filters; the detail page no longer exists.
        $redirect = $request->boolean('to_index') ? redirect()->route('admin.comments.index') : back();

        return $redirect->with('success', 'Đã xóa bình luận và các trả lời.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $count = PanelComment::whereKey($data['ids'])->count();
        PanelComment::whereKey($data['ids'])->delete();

        return back()->with('success', "Đã xóa {$count} bình luận đã chọn cùng các trả lời.");
    }

    private function withStats(Builder $query): Builder
    {
        return $query->withCount([
            'replies',
            'reactions as likes_count' => fn ($reactions) => $reactions->where('value', PanelCommentReaction::LIKE),
            'reactions as dislikes_count' => fn ($reactions) => $reactions->where('value', PanelCommentReaction::DISLIKE),
        ]);
    }

    /** [key => label] for every page that can show the panel. */
    private function locations(): array
    {
        $labels = [
            'ai.home' => 'Chơi với máy (trang chủ)',
            'ai.easiest' => 'Chơi với máy: dễ nhất',
            'ai.newbie' => 'Chơi với máy: mới chơi',
            'ai.easy' => 'Chơi với máy: dễ',
            'ai.normal' => 'Chơi với máy: bình thường',
            'ai.hard' => 'Chơi với máy: khó',
            'ai.hardest' => 'Chơi với máy: khó nhất',
            'ai.master' => 'Chơi với máy: kiện tướng',
            'human.play' => 'Chơi một mình',
            'puzzle.setup' => 'Xếp cờ thế',
            'puzzle.board' => 'Bàn cờ thế',
            'puzzle.list' => 'Danh sách cờ thế',
            'puzzle.rating' => 'Kỷ lục cờ thế',
            'puzzle.ai.solve' => 'Giải cờ thế với máy',
            'room.list' => 'Sảnh chờ',
            'app.dashboard' => 'Thi đấu',
        ];

        $keys = array_keys(config('comments_panel.locations', []));

        return array_combine($keys, array_map(fn ($key) => $labels[$key] ?? $key, $keys));
    }

    /** Public URL of the thread, or null when it cannot be rebuilt from the stored data. */
    private function pageUrl(PanelComment $comment): ?string
    {
        // puzzle.board stores no board, puzzle.ai.solve stores only a hash of the FEN.
        if (in_array($comment->location, ['puzzle.board', 'puzzle.ai.solve'], true)
            || !array_key_exists($comment->location, config('comments_panel.locations', []))) {
            return null;
        }

        $parameters = $comment->location === 'puzzle.rating' ? ['slug' => $comment->location_id] : [];

        return localized_url($comment->location, $parameters, $comment->locale) . '#xq-comments';
    }
}
