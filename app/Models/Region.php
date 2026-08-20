<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'code',
        'type',
        'valid_from',
        'valid_until',
        'is_current',
    ];

    protected $casts = [
        'is_current' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Region::class, 'parent_id');
    }

    public function teamVersions(): HasMany
    {
        return $this->hasMany(TeamVersion::class);
    }
}