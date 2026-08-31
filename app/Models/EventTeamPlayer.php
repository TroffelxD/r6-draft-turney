<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTeamPlayer extends Model
{
    protected $fillable = [
        'event_team_id',
        'player_id',

        'status',
        'primary_role',
        'secondary_role',
        'is_igl',

        'overall_rating',
        'entry_rating',
        'flex_rating',
        'support_rating',
        'igl_rating',

        'stats_available',
    ];

    protected $casts = [
        'is_igl' => 'boolean',
        'stats_available' => 'boolean',
    ];

    public function eventTeam(): BelongsTo
    {
        return $this->belongsTo(EventTeam::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function stats(): HasOne
    {
        return $this->hasOne(PlayerEventStat::class);
    }
    public function roles(): HasMany
    {
        return $this->hasMany(
            EventTeamPlayerRole::class
        );
    }
}