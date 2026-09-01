<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draft extends Model
{
    protected $fillable = [
        'status',
        'difficulty',
        'max_rerolls',
        'rerolls_used',
        'current_round',
        'include_t2',
    ];

    protected $casts = [
        'include_t2' => 'boolean',
    ];

    public function picks(): HasMany
    {
        return $this->hasMany(DraftPick::class);
    }

    public function rerolls(): HasMany
    {
        return $this->hasMany(DraftReroll::class);
    }
}