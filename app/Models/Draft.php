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
        'max_rerolls' => 'integer',
        'rerolls_used' => 'integer',
        'current_round' => 'integer',
    ];

    public function picks(): HasMany
    {
        return $this->hasMany(
            DraftPick::class
        );
    }

    public function rerolls(): HasMany
    {
        return $this->hasMany(
            DraftReroll::class
        );
    }

    public function offers(): HasMany
    {
        return $this->hasMany(
            DraftOffer::class
        );
    }
}