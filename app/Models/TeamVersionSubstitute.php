<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamVersionSubstitute extends Model
{
    protected $fillable = [
        'team_version_id',
        'player_id',

        'overall_rating',
        'role',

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

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}