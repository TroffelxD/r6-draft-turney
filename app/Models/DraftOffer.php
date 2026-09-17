<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DraftOffer extends Model
{
    protected $fillable = [
        'draft_id',
        'event_team_id',
        'round',
        'phase',
        'used',
        'rerolled',
    ];

    protected $casts = [
        'round' => 'integer',
        'used' => 'boolean',
        'rerolled' => 'boolean',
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