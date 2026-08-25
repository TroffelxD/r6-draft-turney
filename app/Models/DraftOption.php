<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DraftOption extends Model
{
    protected $fillable = [
        'draft_session_id',
        'event_team_id',
        'round',
        'is_active',
        'was_rerolled',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'was_rerolled' => 'boolean',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(
            DraftSession::class,
            'draft_session_id'
        );
    }

    public function eventTeam(): BelongsTo
    {
        return $this->belongsTo(EventTeam::class);
    }
}