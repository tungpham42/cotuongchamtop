<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerComment extends Model
{
    /** Comment -> reply -> reply to a reply. */
    public const MAX_DEPTH = 3;

    protected $fillable = [
        'thread_key',
        'user_id',
        'parent_id',
        'depth',
        'body',
    ];

    protected $casts = [
        'depth' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    public function reactions()
    {
        return $this->hasMany(PlayerCommentReaction::class);
    }
}
