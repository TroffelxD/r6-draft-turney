<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeamVersion extends Model
{
    protected $fillable = [
        'team_id',
        'region_id',
        'name',
        'display_name',
        'year',
        'season',
        'snapshot_type',
        'snapshot_date',

        'overall_rating',
        'international_rating',
        'regional_rating',
        'peak_rating',

        'is_draftable',
        'notes',
    ];
    protected $casts = [
        'snapshot_date' => 'date',
        'is_draftable' => 'boolean',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(TeamVersionPlayer::class);
    }

    public function coaches(): HasMany
    {
        return $this->hasMany(TeamVersionCoach::class);
    }

    public function substitutes(): HasMany
    {
        return $this->hasMany(TeamVersionSubstitute::class);
    }
}