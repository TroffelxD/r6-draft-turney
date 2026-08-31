<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTeamPlayerRole extends Model
{
    protected $fillable = [
        'event_team_player_id',
        'role_id',
        'rating',

        'is_primary',
        'is_secondary',
        'is_eligible',

        'confidence',
        'source',
        'source_url',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_secondary' => 'boolean',
        'is_eligible' => 'boolean',
    ];

    public function eventTeamPlayer(): BelongsTo
    {
        return $this->belongsTo(
            EventTeamPlayer::class
        );
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(
            Role::class
        );
    }
}