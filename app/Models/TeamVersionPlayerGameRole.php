<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamVersionPlayerGameRole extends Model
{
    protected $fillable = [
        'team_version_player_id',
        'role_id',
        'priority',
    ];

    public function teamVersionPlayer(): BelongsTo
    {
        return $this->belongsTo(
            TeamVersionPlayer::class
        );
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}