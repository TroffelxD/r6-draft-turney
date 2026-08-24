<?php

namespace App\Services\R6Data\Rating;

class RatingNormalizer
{
    public function normalize(
        float $value,
        float $minObserved,
        float $maxObserved,
        int $targetMin = 50,
        int $targetMax = 110
    ): int {
        if ($maxObserved <= $minObserved) {
            return (int) round(($targetMin + $targetMax) / 2);
        }

        $normalized = (
            ($value - $minObserved)
            / ($maxObserved - $minObserved)
        );

        $normalized = max(0, min(1, $normalized));

        return (int) round(
            $targetMin
            + ($normalized * ($targetMax - $targetMin))
        );
    }
}