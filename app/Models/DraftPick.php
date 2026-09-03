<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DraftPick extends Model
{
    protected $fillable = [
        'draft_id',
        'event_team_player_id',
        'event_team_coach_id',
        'draft_slot_id',
        'pick_type',
        'pick_number',
    ];

    protected $casts = [
        'pick_number' => 'integer',
    ];

    public function draft(): BelongsTo
    {
        return $this->belongsTo(
            Draft::class
        );
    }

    public function eventTeamPlayer(): BelongsTo
    {
        return $this->belongsTo(
            EventTeamPlayer::class
        );
    }

    public function eventTeamCoach(): BelongsTo
    {
        return $this->belongsTo(
            EventTeamCoach::class
        );
    }

    public function draftSlot(): BelongsTo
    {
        return $this->belongsTo(
            DraftSlot::class
        );
    }
}