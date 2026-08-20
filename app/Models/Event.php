<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'year',
        'start_date',
        'end_date',
        'tier',
        'type',
        'region_id',
        'is_international',
        'draft_eligible',
        'competitive_level',
        'rating_weight',
        'source_name',
        'source_url',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_international' => 'boolean',
        'draft_eligible' => 'boolean',
        'rating_weight' => 'decimal:2',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(EventTeam::class);
    }
}