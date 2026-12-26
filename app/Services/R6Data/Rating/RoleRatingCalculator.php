<?php

namespace App\Services\R6Data\Rating;

use App\Models\EventTeamPlayer;

class RoleRatingCalculator
{
    public function calculate(
        EventTeamPlayer $eventPlayer
    ): array {
        $stats = $eventPlayer->stats;

        if (!$stats) {
            return [
                'entry_rating' => null,
                'flex_rating' => null,
                'support_rating' => null,
                'igl_rating' => null,
            ];
        }

        $scores = [
            'entry_rating' => $this->entryRating($eventPlayer),
            'flex_rating' => $this->flexRating($eventPlayer),
            'support_rating' => $this->supportRating($eventPlayer),
            'igl_rating' => $this->iglRating($eventPlayer),
        ];

        $overall = $eventPlayer->overall_rating;
        if ($overall === null) {
            return $scores;
        }

        // Treat draft suggestions as estimates only. Never change historical role metadata.
        $main = $eventPlayer->primary_role ?? $eventPlayer->draft_role;
        $best = max($scores);
        $mainKey = $main.'_rating';
        if (! isset($scores[$mainKey])) {
            $mainKey = array_search($best, $scores, true);
        }
        foreach ($scores as $key => $score) {
            $gap = $best - $score;
            $offset = match (true) {
                $key === $mainKey => max(-1, min(3, 2 - (int) round($gap / 2) + (int) round(($score - 86) / 6))),
                $key === $eventPlayer->secondary_role.'_rating' => -min(5, 2 + (int) round($gap / 3)),
                $gap <= 6 => -min(10, 6 + (int) round($gap * 2 / 3)),
                default => -min(20, 11 + $gap - 7),
            };
            $scores[$key] = min(100, $overall + $offset);
        }

        return $scores;
    }

    private function entryRating(
        EventTeamPlayer $player
    ): int {
        $stats = $player->stats;

        $score =
            $this->normKpr($stats->kpr) * 0.30
            + $this->entryScore($stats) * 0.30
            + $this->normKd($stats->kd) * 0.15
            + $this->normSourceRating($stats->source_rating) * 0.15
            + $this->normKost($stats->kost) * 0.05
            + $this->clutchScore($stats->clutches) * 0.05;

        return $this->toRating(
            $score,
            $player
        );
    }

    private function flexRating(
        EventTeamPlayer $player
    ): int {
        $stats = $player->stats;

        $score =
            $this->normSourceRating($stats->source_rating) * 0.25
            + $this->normKpr($stats->kpr) * 0.20
            + $this->normKd($stats->kd) * 0.15
            + $this->normKost($stats->kost) * 0.15
            + $this->entryScore($stats) * 0.10
            + $this->survivalScore($stats->survival_rate) * 0.10
            + $this->utilityScore($stats) * 0.05;

        return $this->toRating(
            $score,
            $player
        );
    }

    private function supportRating(
        EventTeamPlayer $player
    ): int {
        $stats = $player->stats;

        $score =
            $this->normKost($stats->kost) * 0.25
            + $this->survivalScore($stats->survival_rate) * 0.20
            + $this->plantScore($stats->plants) * 0.15
            + $this->normSourceRating($stats->source_rating) * 0.15
            + $this->clutchScore($stats->clutches) * 0.10
            + $this->normKd($stats->kd) * 0.10
            + $this->normKpr($stats->kpr) * 0.05;

        return $this->toRating(
            $score,
            $player
        );
    }

    private function iglRating(
        EventTeamPlayer $player
    ): int {
        $stats = $player->stats;

        $score =
            $this->normSourceRating($stats->source_rating) * 0.20
            + $this->normKost($stats->kost) * 0.20
            + $this->survivalScore($stats->survival_rate) * 0.15
            + $this->teamPlacementScore($player) * 0.20
            + $this->clutchScore($stats->clutches) * 0.10
            + $this->normKd($stats->kd) * 0.10
            + $this->normKpr($stats->kpr) * 0.05;

        return $this->toRating(
            $score,
            $player
        );
    }

    private function toRating(
        float $score,
        EventTeamPlayer $player
    ): int {
        $score = max(0, min(1, $score));

        $rating = 65 + ($score * 35);

        $eventBonus = match (
            $player->eventTeam?->event?->type
        ) {
            'invitational' => 3,
            'major', 'ewc', 'gamers8' => 2,
            'regional_final' => 1,
            'regional_stage' => 0,
            'regional_kickoff' => -1,
            'challenger_series',
            'challenger_circuit' => -2,
            default => 0,
        };

        $rating += $eventBonus;

        return max(
            50,
            min(
                110,
                (int) round($rating)
            )
        );
    }

    private function normSourceRating(
        ?float $value
    ): float {
        return $this->scale(
            $value,
            0.70,
            1.40
        );
    }

    private function normKpr(
        ?float $value
    ): float {
        return $this->scale(
            $value,
            0.40,
            1.10
        );
    }

    private function normKd(
        ?float $value
    ): float {
        return $this->scale(
            $value,
            0.60,
            1.60
        );
    }

    private function normKost(
        ?float $value
    ): float {
        if ($value !== null && $value > 1) {
            $value /= 100;
        }

        return $this->scale(
            $value,
            0.50,
            0.85
        );
    }

    private function survivalScore(
        ?float $value
    ): float {
        if ($value !== null && $value > 1) {
            $value /= 100;
        }

        return $this->scale(
            $value,
            0.20,
            0.60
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

        $kills = (int) $stats->entry_kills;
        $deaths = (int) $stats->entry_deaths;

        $total = $kills + $deaths;

        if ($total === 0) {
            return 0.5;
        }

        return max(
            0,
            min(1, $kills / $total)
        );
    }

    private function clutchScore(
        ?int $clutches
    ): float {
        return min(
            ($clutches ?? 0) / 6,
            1
        );
    }

    private function plantScore(
        ?int $plants
    ): float {
        return min(
            ($plants ?? 0) / 12,
            1
        );
    }

    private function utilityScore(
        $stats
    ): float {
        return
            $this->clutchScore(
                $stats->clutches
            ) * 0.5
            +
            $this->plantScore(
                $stats->plants
            ) * 0.5;
    }

    private function teamPlacementScore(
        EventTeamPlayer $player
    ): float {
        $placement =
            $player->eventTeam?->placement;

        if ($placement === null) {
            return 0.5;
        }

        return match (true) {
            $placement === 1 => 1.0,
            $placement === 2 => 0.95,
            $placement <= 4 => 0.90,
            $placement <= 8 => 0.80,
            $placement <= 12 => 0.70,
            $placement <= 16 => 0.60,
            default => 0.50,
        };
    }

    private function scale(
        ?float $value,
        float $min,
        float $max
    ): float {
        if ($value === null) {
            return 0.5;
        }

        $value = max(
            $min,
            min($max, $value)
        );

        return ($value - $min)
            / ($max - $min);
    }
}
