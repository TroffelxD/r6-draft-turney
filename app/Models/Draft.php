<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draft extends Model
{
    protected $fillable = [
        'status',
        'phase',
        'difficulty',
        'max_rerolls',
        'rerolls_used',
        'current_round',
        'include_t2',
    ];

    protected $casts = [
        'max_rerolls' => 'integer',
        'rerolls_used' => 'integer',
        'current_round' => 'integer',
        'include_t2' => 'boolean',
    ];

    public function picks(): HasMany
    {
        return $this->hasMany(
            DraftPick::class
        );
    }

    public function offers(): HasMany
    {
        return $this->hasMany(
            DraftOffer::class
        );
    }

    public function rerolls(): HasMany
    {
        return $this->hasMany(
            DraftReroll::class
        );
    }
}