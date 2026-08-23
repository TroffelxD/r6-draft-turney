<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalIdentity extends Model
{
    protected $fillable = [
        'entity_type',
        'entity_id',
        'source',
        'external_id',
        'external_name',
        'external_url',
    ];
}