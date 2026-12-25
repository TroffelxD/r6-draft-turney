<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTeam extends Model
{
    protected $fillable = [
        'event_id',
        'team_id',
        'region_id',
        'placement',
        'group_placement',

        'matches_played',
        'matches_won',
        'matches_lost',

        'maps_played',
        'maps_won',
        'maps_lost',

        'rounds_won',
        'rounds_lost',

        'overall_rating',
        'attack_rating',
        'defense_rating',
        'map_pool_rating',
        'consistency_rating',

        'data_confidence',
        'roster_verified',
        'stats_verified',
        'source_url',
        'logo_url',
        'historical_name',
    ];

    protected $casts = [
        'roster_verified' => 'boolean',
        'stats_verified' => 'boolean',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function displayName(): ?string
    {
        return $this->historical_name ?? $this->team?->name;
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(EventTeamPlayer::class);
    }

    public function coaches(): HasMany
    {
        return $this->hasMany(EventTeamCoach::class);
    }
}