<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DraftSlot extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'required_role_id',
        'sort_order',
    ];

    public function requiredRole(): BelongsTo
    {
        return $this->belongsTo(
            Role::class,
            'required_role_id'
        );
    }
}