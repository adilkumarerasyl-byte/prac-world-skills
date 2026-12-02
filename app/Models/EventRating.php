<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventRating extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attendee_id',
        'event_id',
        'rating',
        'comment',
        'rated_at',
    ];
}
