<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Secret server-side state of an online Cờ úp room. Never serialise this to a client. */
class CoupGame extends Model
{
    protected $fillable = ['room_code', 'state', 'version'];

    // `state` holds the face-down identities: keep it out of any accidental toArray()/toJson().
    protected $hidden = ['state'];

    protected $casts = ['version' => 'integer'];
}
