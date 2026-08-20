<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeamVersionPlayer extends Model
{
    protected $fillable = [
        'team_version_id',
        'player_id',
        'primary_role',

        'overall_rating',

        'entry_rating',
        'flex_rating',
        'support_rating',
        'igl_rating',

        'mechanics_rating',
        'game_sense_rating',
        'clutch_rating',
        'consistency_rating',

        'rating_2_0',
        'kpr',
        'dpr',

        'is_starter',
    ];

    protected $casts = [
        'is_starter' => 'boolean',

        'rating_2_0' => 'decimal:2',
        'kpr' => 'decimal:2',
        'dpr' => 'decimal:2',
    ];

    public function teamVersion(): BelongsTo
    {
        return $this->belongsTo(TeamVersion::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
    public function roleRatings(): HasMany
    {
        return $this->hasMany(
            TeamVersionPlayerRoleRating::class
            );
    }

    public function gameRoles(): HasMany
    {
        return $this->hasMany(
            TeamVersionPlayerGameRole::class
        );
    }   
    
}