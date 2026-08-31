<?php

namespace App\Services\R6Data\Rating;

class RatingNormalizer
{
    public function relative(
        ?float $value,
        array $range,
        float $fallback = 0.5
    ): float {
        if ($value === null) {
            return $fallback;
        }

        $min = (float) ($range['min'] ?? 0);
        $max = (float) ($range['max'] ?? 1);

        if ($max <= $min) {
            return $fallback;
        }

        $normalized = ($value - $min) / ($max - $min);

        return max(0.0, min(1.0, $normalized));
    }
}