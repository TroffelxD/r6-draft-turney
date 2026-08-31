<?php

namespace App\Services\R6Data\Rating;

use App\Models\Event;
use App\Models\EventTeamPlayer;

class PlayerRatingCalculator
{
    public function __construct(
        private readonly RatingNormalizer $normalizer,
        private readonly EventRatingContext $contextBuilder
    ) {
    }

    public function calculate(
        EventTeamPlayer $eventPlayer
    ): ?int {
        $stats = $eventPlayer->stats;

        if (!$stats) {
            return null;
        }

        $event = $eventPlayer->eventTeam?->event;

        if (!$event) {
            return null;
        }

        $context = $this->contextBuilder->build($event);

        $performance = $this->performanceScore(
            $stats,
            $context
        );

        $placement = $this->placementModifier(
            $eventPlayer
        );

        $eventModifier = $this->eventModifier(
            $event
        );

        $sampleModifier = $this->sampleSizeModifier(
            (int) ($stats->maps ?? 0)
        );

        /*
         * Basis:
         * 70–100 aus purer Event-Performance.
         */
        $rating = 70 + ($performance * 30);

        /*
         * Kleine kontrollierte Modifikatoren.
         */
        $rating += $placement;
        $rating += $eventModifier;

        /*
         * Kleine Samples ziehen Richtung Durchschnitt.
         */
        $rating = 80 + (($rating - 80) * $sampleModifier);

        return $this->capRating(
            (int) round($rating)
        );
    }

    private function performanceScore(
        $stats,
        array $context
    ): float {
        $source = $this->normalizer->relative(
            $stats->source_rating !== null
                ? (float) $stats->source_rating
                : null,
            $context['source_rating'],
            0.5
        );

        $kpr = $this->normalizer->relative(
            $stats->kpr !== null
                ? (float) $stats->kpr
                : null,
            $context['kpr'],
            0.5
        );

        $kd = $this->normalizer->relative(
            $stats->kd !== null
                ? (float) $stats->kd
                : null,
            $context['kd'],
            0.5
        );

        $kost = $this->normalizer->relative(
            $stats->kost !== null
                ? (float) $stats->kost
                : null,
            $context['kost'],
            0.5
        );

        $survival = $this->normalizer->relative(
            $stats->survival_rate !== null
                ? (float) $stats->survival_rate
                : null,
            $context['survival'],
            0.5
        );

        $entry = $this->entryScore($stats);

        $utility = $this->utilityScore($stats);

        return
            ($source * 0.30)
            + ($kpr * 0.20)
            + ($kd * 0.15)
            + ($kost * 0.15)
            + ($survival * 0.05)
            + ($entry * 0.10)
            + ($utility * 0.05);
    }

    private function entryScore($stats): float
    {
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
            0.0,
            min(1.0, $kills / $total)
        );
    }

    private function utilityScore($stats): float
    {
        $clutches = (int) ($stats->clutches ?? 0);
        $plants = (int) ($stats->plants ?? 0);

        $clutchScore = min($clutches / 6, 1);
        $plantScore = min($plants / 12, 1);

        return
            ($clutchScore * 0.60)
            + ($plantScore * 0.40);
    }

    private function placementModifier(
        EventTeamPlayer $eventPlayer
    ): float {
        $placement = $eventPlayer
            ->eventTeam
            ?->placement;

        if ($placement === null) {
            return 0;
        }

        return match (true) {
            $placement === 1 => 3.0,
            $placement === 2 => 2.0,
            $placement <= 4 => 1.5,
            $placement <= 8 => 0.5,
            $placement <= 12 => 0.0,
            $placement <= 16 => -0.5,
            default => -1.0,
        };
    }

    private function eventModifier(
        Event $event
    ): float {
        return match ($event->type) {
            'invitational' => 3.0,

            'major',
            'ewc',
            'gamers8' => 2.0,

            'regional_final' => 1.0,

            'regional_stage' => 0.0,

            'regional_kickoff' => -0.5,

            'challenger_series',
            'challenger_circuit' => -2.0,

            default => -1.0,
        };
    }

    private function sampleSizeModifier(
        int $maps
    ): float {
        return match (true) {
            $maps >= 20 => 1.00,
            $maps >= 15 => 0.97,
            $maps >= 10 => 0.93,
            $maps >= 6 => 0.88,
            $maps >= 3 => 0.80,
            default => 0.70,
        };
    }

    private function capRating(
        int $rating
    ): int {
        return max(
            50,
            min(110, $rating)
        );
    }
}