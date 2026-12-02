<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionRating extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attendee_id',
        'session_id',
        'rating',
        'rated_at',
    ];
}
