<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DraftPick extends Model
{
    protected $fillable = [
        'draft_session_id',
        'event_team_player_id',
        'assigned_role',
        'pick_number',
        'rating_snapshot',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(
            DraftSession::class,
            'draft_session_id'
        );
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(
            EventTeamPlayer::class,
            'event_team_player_id'
        );
    }
}