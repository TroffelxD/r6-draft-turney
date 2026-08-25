<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DraftSession extends Model
{
    protected $fillable = [
        'user_id',
        'difficulty',
        'status',
        'current_round',
        'rerolls_left',
        'max_players',
        'include_t2',
        'min_year',
        'max_year',
    ];

    protected $casts = [
        'include_t2' => 'boolean',
    ];

    public function picks(): HasMany
    {
        return $this->hasMany(DraftPick::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(DraftOption::class);
    }
}