<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DraftReroll extends Model
{
    protected $fillable = [
        'draft_id',
        'event_team_id',
        'round',
    ];

    protected $casts = [
        'round' => 'integer',
    ];

    public function draft(): BelongsTo
    {
        return $this->belongsTo(
            Draft::class
        );
    }

    public function eventTeam(): BelongsTo
    {
        return $this->belongsTo(
            EventTeam::class
        );
    }
}