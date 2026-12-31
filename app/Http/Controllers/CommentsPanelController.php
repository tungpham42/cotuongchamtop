<?php

namespace App\Http\Controllers;

use App\Models\PanelComment;
use App\Models\PanelCommentReaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommentsPanelController extends Controller
{
    private const PER_PAGE = 20;

    /** Avatar URLs built during this request (generated avatars are costly). */
    private array $avatars = [];

    /**
     * Sends a guest to the login page and remembers where they were reading,
     * so LoginController / RegisterController bring them back afterwards.
     */
    public function login(Request $request): RedirectResponse
    {
        $to = $request->query('to');
        $locale = $request->query('locale');

        // Only a path on this site: no scheme, no "//host", no backslashes or control characters.
        $safe = is_string($to) && preg_match('#^/(?!/)[^\\\\\x00-\x20]*$#', $to) === 1;
        $target = $safe ? url($to) . '#xq-comments' : url('/');

        if ($request->user()) {
            return redirect()->to($target);
        }

        $locale = in_array($locale, config('locales.supported', []), true) ? $locale : config('locales.default', 'vi');
        $page = $request->query('register') ? 'register' : 'login';

        if ($safe) {
            $request->session()->put('previousUrl', $target);
        }

        return redirect()->to(localized_url($page, [], $locale));
    }

    public function index(Request $request): JsonResponse
    {
        [$locale, $location, $locationId] = $this->thread($request);
        $request->validate(['before' => ['nullable', 'integer', 'min:1']]);

        // Newest comments first; replies under each one read oldest first.
        $comments = $this->withDetails(PanelComment::query(), (int) $request->user()?->id)
            ->at($locale, $location, $locationId)
            ->whereNull('parent_id')
            ->when($request->integer('before'), fn ($query, $before) => $query->where('id', '<', $before))
            ->orderByDesc('id')
            ->limit(self::PER_PAGE + 1)
            ->get();

        return response()->json([
            'comments' => $comments->take(self::PER_PAGE)->map(fn ($comment) => $this->transform($comment))->values(),
            'has_more' => $comments->count() > self::PER_PAGE,
            'total' => PanelComment::query()->at($locale, $location, $locationId)->count(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        [$locale, $location, $locationId] = $this->thread($request);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $parent = null;

        if (!empty($data['parent_id'])) {
            // The parent must be on the same page in the same language, and not already at the deepest level.
            $parent = PanelComment::query()->at($locale, $location, $locationId)->find($data['parent_id']);

            if (!$parent || $parent->depth >= PanelComment::MAX_DEPTH) {
                return response()->json(['message' => __('Không thể trả lời bình luận này.')], 422);
            }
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

        $comment->setRelation('user', $request->user());

        return response()->json(['comment' => $this->transform($comment)], 201);
    }

    /** Like or dislike. Sending the same reaction again removes it. */
    public function react(Request $request, PanelComment $comment): JsonResponse
    {
        $data = $request->validate([
            'value' => ['required', 'integer', Rule::in([PanelCommentReaction::LIKE, PanelCommentReaction::DISLIKE])],
        ]);

        $value = (int) $data['value'];
        $userId = $request->user()->id;

        $mine = DB::transaction(function () use ($comment, $userId, $value) {
            // Lock the comment so double clicks cannot insert two reactions.
            PanelComment::whereKey($comment->id)->lockForUpdate()->first();

            $reaction = $comment->reactions()->where('user_id', $userId)->first();

            if ($reaction && $reaction->value === $value) {
                $reaction->delete();

                return 0;
            }

            $comment->reactions()->updateOrCreate(['user_id' => $userId], ['value' => $value]);

            return $value;
        });

        return response()->json([
            'likes' => $comment->reactions()->where('value', PanelCommentReaction::LIKE)->count(),
            'dislikes' => $comment->reactions()->where('value', PanelCommentReaction::DISLIKE)->count(),
            'my_reaction' => $mine,
        ]);
    }

    /** Validates which thread is being read or written: [locale, location, location_id]. */
    private function thread(Request $request): array
    {
        $locale = $request->validate([
            'locale' => ['required', 'string', Rule::in(config('locales.supported', []))],
        ])['locale'];

        // This route has no locale middleware: answer in the language of the page.
        app()->setLocale($locale);

        $locations = config('comments_panel.locations', []);

        $request->validate(['location' => ['required', 'string', Rule::in(array_keys($locations))]]);
        $location = $request->input('location');

        if (!$locations[$location]) {
            return [$locale, $location, ''];
        }

        $request->validate(['location_id' => ['required', 'string', 'max:191']]);

        return [$locale, $location, $request->input('location_id')];
    }

    /** Eager loads authors, counts and the viewer's reaction for every level. */
    private function withDetails($query, int $userId, int $depth = 1)
    {
        $query->with([
            'user',
            'reactions' => fn ($reactions) => $reactions->where('user_id', $userId),
        ])->withCount([
            'reactions as likes_count' => fn ($reactions) => $reactions->where('value', PanelCommentReaction::LIKE),
            'reactions as dislikes_count' => fn ($reactions) => $reactions->where('value', PanelCommentReaction::DISLIKE),
        ]);

        if ($depth < PanelComment::MAX_DEPTH) {
            $query->with(['replies' => fn ($replies) => $this->withDetails($replies, $userId, $depth + 1)]);
        }

        return $query;
    }

    private function transform(PanelComment $comment): array
    {
        $user = $comment->user;

        return [
            'id' => $comment->id,
            'depth' => $comment->depth,
            'body' => $comment->body,
            'author' => $user->name,
            'avatar' => $this->avatars[$user->id] ??= $user->getAvatarUrl(36, 16),
            'created_at' => $comment->created_at->toIso8601String(),
            'likes' => (int) $comment->likes_count,
            'dislikes' => (int) $comment->dislikes_count,
            'my_reaction' => $comment->relationLoaded('reactions') ? (int) ($comment->reactions->first()?->value ?? 0) : 0,
            'replies' => $comment->relationLoaded('replies')
                ? $comment->replies->map(fn ($reply) => $this->transform($reply))->values()
                : [],
        ];
    }
}
