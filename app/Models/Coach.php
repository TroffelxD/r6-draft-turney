<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coach extends Model
{
    protected $fillable = [
        'nickname',
        'real_name',
        'country_id',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(
            Country::class
        );
    }

    public function teamVersions(): HasMany
    {
        return $this->hasMany(
            TeamVersionCoach::class
        );
    }

    public function eventTeams(): HasMany
    {
        return $this->hasMany(
            EventTeamCoach::class
        );
    }
}