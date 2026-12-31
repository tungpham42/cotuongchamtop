<?php

namespace App\Http\Controllers;

use App\Models\PlayerComment;
use App\Models\PlayerCommentReaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlayerCommentController extends Controller
{
    private const PER_PAGE = 20;

    private const THREAD_RULES = ['required', 'string', 'max:191', 'regex:/^[\pL\pM\pN:_.\-]+$/u'];

    /** Avatar URLs built during this request (generated avatars are costly). */
    private array $avatars = [];

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'thread' => self::THREAD_RULES,
            'before' => ['nullable', 'integer', 'min:1'],
        ]);

        $userId = $request->user()->id;

        // Newest comments first; replies under each one read oldest first.
        $comments = $this->withDetails(PlayerComment::query(), $userId)
            ->where('thread_key', $data['thread'])
            ->whereNull('parent_id')
            ->when($data['before'] ?? null, fn ($query, $before) => $query->where('id', '<', $before))
            ->orderByDesc('id')
            ->limit(self::PER_PAGE + 1)
            ->get();

        return response()->json([
            'comments' => $comments->take(self::PER_PAGE)->map(fn ($comment) => $this->transform($comment))->values(),
            'has_more' => $comments->count() > self::PER_PAGE,
            'total' => PlayerComment::where('thread_key', $data['thread'])->count(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'thread' => self::THREAD_RULES,
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $parent = null;

        if (!empty($data['parent_id'])) {
            $parent = PlayerComment::where('thread_key', $data['thread'])->find($data['parent_id']);

            if (!$parent || $parent->depth >= PlayerComment::MAX_DEPTH) {
                return response()->json(['message' => __('Không thể trả lời bình luận này.')], 422);
            }
        }

        $comment = PlayerComment::create([
            'thread_key' => $data['thread'],
            'user_id' => $request->user()->id,
            'parent_id' => $parent?->id,
            'depth' => $parent ? $parent->depth + 1 : 1,
            'body' => $data['body'],
        ]);

        $comment->setRelation('user', $request->user());

        return response()->json(['comment' => $this->transform($comment)], 201);
    }

    /** Like or dislike. Sending the same reaction again removes it. */
    public function react(Request $request, PlayerComment $comment): JsonResponse
    {
        $data = $request->validate([
            'value' => ['required', 'integer', Rule::in([PlayerCommentReaction::LIKE, PlayerCommentReaction::DISLIKE])],
        ]);

        $value = (int) $data['value'];
        $userId = $request->user()->id;

        $mine = DB::transaction(function () use ($comment, $userId, $value) {
            // Lock the comment so double clicks cannot insert two reactions.
            PlayerComment::whereKey($comment->id)->lockForUpdate()->first();

            $reaction = $comment->reactions()->where('user_id', $userId)->first();

            if ($reaction && $reaction->value === $value) {
                $reaction->delete();

                return 0;
            }

            $comment->reactions()->updateOrCreate(['user_id' => $userId], ['value' => $value]);

            return $value;
        });

        return response()->json([
            'likes' => $comment->reactions()->where('value', PlayerCommentReaction::LIKE)->count(),
            'dislikes' => $comment->reactions()->where('value', PlayerCommentReaction::DISLIKE)->count(),
            'my_reaction' => $mine,
        ]);
    }

    /** Eager loads authors, counts and the viewer's reaction for every level. */
    private function withDetails($query, int $userId, int $depth = 1)
    {
        $query->with([
            'user',
            'reactions' => fn ($reactions) => $reactions->where('user_id', $userId),
        ])->withCount([
            'reactions as likes_count' => fn ($reactions) => $reactions->where('value', PlayerCommentReaction::LIKE),
            'reactions as dislikes_count' => fn ($reactions) => $reactions->where('value', PlayerCommentReaction::DISLIKE),
        ]);

        if ($depth < PlayerComment::MAX_DEPTH) {
            $query->with(['replies' => fn ($replies) => $this->withDetails($replies, $userId, $depth + 1)]);
        }

        return $query;
    }

    private function transform(PlayerComment $comment): array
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
