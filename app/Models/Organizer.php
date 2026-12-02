<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organizer extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'password_hash',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
