<?php

namespace App\Services\R6Data\Normalization;

use Illuminate\Support\Str;

class NameNormalizer
{
    public function normalize(string $value): string
    {
        return Str::of($value)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9]/', '')
            ->toString();
    }
}