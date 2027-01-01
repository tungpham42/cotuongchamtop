<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PanelComment extends Model
{
    /** Comment -> reply -> reply to a reply. */
    public const MAX_DEPTH = 5;

    protected $fillable = ['locale', 'location', 'location_id', 'user_id', 'parent_id', 'depth', 'body'];

    protected $casts = ['depth' => 'integer'];

    /** One thread: a page (and the item on it) in one language. */
    public function scopeAt(Builder $query, string $locale, string $location, string $locationId = ''): Builder
    {
        return $query->where('locale', $locale)->where('location', $location)->where('location_id', $locationId);
    }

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
        return $this->hasMany(PanelCommentReaction::class);
    }
}
