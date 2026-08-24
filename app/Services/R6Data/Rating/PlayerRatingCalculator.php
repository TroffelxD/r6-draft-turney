<?php

namespace App\Services\R6Data\Rating;

use App\Models\EventTeamPlayer;

class PlayerRatingCalculator
{
    public function calculate(
        EventTeamPlayer $eventPlayer
    ): ?int {
        $stats = $eventPlayer->stats;

        if (!$stats) {
            return null;
        }

        $score = 0.0;

        /*
         * 1. Source Rating
         */
        if ($stats->source_rating !== null) {
            $score += $this->normalizeSourceRating(
                (float) $stats->source_rating
            ) * 0.45;
        }

        /*
         * 2. KPR
         */
        if ($stats->kpr !== null) {
            $score += $this->normalizeKpr(
                (float) $stats->kpr
            ) * 0.15;
        }

        /*
         * 3. KD
         */
        if ($stats->kd !== null) {
            $score += $this->normalizeKd(
                (float) $stats->kd
            ) * 0.10;
        }

        /*
         * 4. KOST
         */
        if ($stats->kost !== null) {
            $score += $this->normalizeKost(
                (float) $stats->kost
            ) * 0.10;
        }

        /*
         * 5. Entry performance
         */
        $score += $this->entryScore($stats) * 0.10;

        /*
         * 6. Clutches / plants
         */
        $score += $this->utilityScore($stats) * 0.05;

        /*
         * 7. Team placement
         */
        $score += $this->placementScore(
            $eventPlayer
        ) * 0.05;

        $score = max(0, min(1, $score));

        return (int) round(
            50 + ($score * 60)
        );
    }

    private function normalizeSourceRating(
        float $rating
    ): float {
        /*
         * Example expected range:
         * 0.70 -> 1.40
         */
        return $this->scale(
            $rating,
            0.70,
            1.40
        );
    }

    private function normalizeKpr(
        float $kpr
    ): float {
        return $this->scale(
            $kpr,
            0.40,
            1.10
        );
    }

    private function normalizeKd(
        float $kd
    ): float {
        return $this->scale(
            $kd,
            0.60,
            1.60
        );
    }

    private function normalizeKost(
        float $kost
    ): float {
        /*
         * Supports both:
         * 0.72
         * and 72
         */

        if ($kost > 1) {
            $kost /= 100;
        }

        return $this->scale(
            $kost,
            0.50,
            0.85
        );
    }

    private function entryScore(
        $stats
    ): float {
        if (
            $stats->entry_kills === null
            || $stats->entry_deaths === null
        ) {
            return 0.5;
        }

        $total = (
            $stats->entry_kills
            + $stats->entry_deaths
        );

        if ($total <= 0) {
            return 0.5;
        }

        return $stats->entry_kills / $total;
    }

    private function utilityScore(
        $stats
    ): float {
        $clutches = (int) (
            $stats->clutches ?? 0
        );

        $plants = (int) (
            $stats->plants ?? 0
        );

        /*
         * Simple first version.
         */
        $score =
            min($clutches / 5, 1) * 0.6
            +
            min($plants / 10, 1) * 0.4;

        return min($score, 1);
    }

    private function placementScore(
        EventTeamPlayer $eventPlayer
    ): float {
        $placement = $eventPlayer
            ->eventTeam
            ?->placement;

        if ($placement === null) {
            return 0.5;
        }

        return match (true) {
            $placement === 1 => 1.00,
            $placement === 2 => 0.95,
            $placement <= 4 => 0.90,
            $placement <= 8 => 0.80,
            $placement <= 12 => 0.70,
            $placement <= 16 => 0.60,
            default => 0.50,
        };
    }

    private function scale(
        float $value,
        float $min,
        float $max
    ): float {
        if ($max <= $min) {
            return 0.5;
        }

        $value = max(
            $min,
            min($max, $value)
        );

        return (
            ($value - $min)
            / ($max - $min)
        );
    }
}