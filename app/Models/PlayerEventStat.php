<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerEventStat extends Model
{
    protected $fillable = [
        'event_team_player_id',

        'matches',
        'maps',
        'rounds',

        'kills',
        'deaths',
        'assists',

        'kd',
        'kpr',
        'dpr',

        'entry_kills',
        'entry_deaths',
        'entry_balance',

        'plants',
        'clutches',

        'kost',
        'survival_rate',
        'headshot_percentage',

        'source_rating',
        'rating_system',

        'source_name',
        'source_url',
    ];

    public function eventTeamPlayer(): BelongsTo
    {
        return $this->belongsTo(EventTeamPlayer::class);
    }
}