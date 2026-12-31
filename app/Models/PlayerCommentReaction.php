<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerCommentReaction extends Model
{
    public const LIKE = 1;
    public const DISLIKE = -1;

    protected $fillable = [
        'player_comment_id',
        'user_id',
        'value',
    ];

    protected $casts = [
        'value' => 'integer',
    ];

    public function comment()
    {
        return $this->belongsTo(PlayerComment::class, 'player_comment_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
