<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTeamCoach extends Model
{
    protected $fillable = [
        'event_team_id',
        'coach_id',
        'portrait_url',
        'source_url',
        'active_from',
        'active_until',

        'role',

        'overall_rating',
        'strategy_rating',
        'adaptability_rating',
        'map_pool_rating',
    ];

    protected $casts = [
        'overall_rating' => 'integer',
        'strategy_rating' => 'integer',
        'adaptability_rating' => 'integer',
        'map_pool_rating' => 'integer',
    ];

    public function eventTeam(): BelongsTo
    {
        return $this->belongsTo(
            EventTeam::class
        );
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(
            Coach::class
        );
    }
}