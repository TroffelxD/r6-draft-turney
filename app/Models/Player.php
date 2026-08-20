<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    protected $fillable = [
        'nickname',
        'real_name',
        'country_id',
        'birth_date',
        'is_active',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function teamVersions(): HasMany
    {
        return $this->hasMany(TeamVersionPlayer::class);
    }

    public function substitutes(): HasMany
    {
        return $this->hasMany(TeamVersionSubstitute::class);
    }
}