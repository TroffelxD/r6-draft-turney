<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamVersionCoach extends Model
{
    protected $fillable = [
        'team_version_id',
        'coach_id',

        'overall_rating',

        'strategy_rating',
        'attack_rating',
        'defense_rating',
        'adaptability_rating',
        'map_pool_rating',

        'buff_type',
        'buff_strength',

        'notes',
    ];

    protected $casts = [
        'buff_strength' => 'decimal:2',
    ];

    public function teamVersion(): BelongsTo
    {
        return $this->belongsTo(TeamVersion::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }
}