<?php

namespace App\Services\R6Data\Rating;

use App\Models\EventTeam;

class TeamRatingCalculator
{
    public function calculate(
        EventTeam $eventTeam
    ): ?int {
        $eventTeam->loadMissing([
            'players' => function ($query) {
                $query
                    ->where('status', 'starter')
                    ->whereNotNull('overall_rating');
            },
        ]);

        $ratings = $eventTeam
            ->players
            ->pluck('overall_rating')
            ->filter(
                fn ($rating) =>
                    $rating !== null
            )
            ->map(
                fn ($rating) =>
                    (float) $rating
            )
            ->sortDesc()
            ->take(5)
            ->values();

        /*
         * Für ein vollständiges historisches
         * Lineup brauchen wir 5 bewertete Starter.
         */
        if ($ratings->count() < 5) {
            return null;
        }

        $average = $ratings->avg();

        $starPower = $ratings
            ->take(2)
            ->avg();

        $floor = $ratings
            ->sort()
            ->take(2)
            ->avg();

        /*
         * Teamstärke:
         *
         * 70 % gesamtes Lineup
         * 20 % Star-Power
         * 10 % schwächste Spieler
         */
        $rating =
            ($average * 0.70)
            + ($starPower * 0.20)
            + ($floor * 0.10);

        /*
         * Kleiner Performance-Bonus/Malus
         * anhand der tatsächlichen Map-Winrate,
         * sofern diese Daten vorhanden sind.
         */
        $mapsPlayed = (int) (
            $eventTeam->maps_played ?? 0
        );

        $mapsWon = (int) (
            $eventTeam->maps_won ?? 0
        );

        if ($mapsPlayed > 0) {
            $mapWinRate =
                $mapsWon / $mapsPlayed;

            /*
             * 50 % Winrate = ±0
             *
             * 100 % = +5
             * 0 %   = -5
             */
            $performanceModifier =
                ($mapWinRate - 0.5) * 10;

            $rating +=
                $performanceModifier;
        }

        return $this->clamp(
            (int) round($rating)
        );
    }

    private function clamp(
        int $rating
    ): int {
        return max(
            50,
            min(110, $rating)
        );
    }
}
