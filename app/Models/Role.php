<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function ratings(): HasMany
    {
        return $this->hasMany(
            TeamVersionPlayerRoleRating::class
        );
    }

    public function gameRolePlayers(): HasMany
    {
        return $this->hasMany(
            TeamVersionPlayerGameRole::class
        );
    }

    public function eventPlayers(): HasMany
    {
        return $this->hasMany(
            EventTeamPlayerRole::class
        );
    }
}