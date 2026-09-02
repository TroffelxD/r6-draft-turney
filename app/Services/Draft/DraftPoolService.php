<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\EventTeam;
use Illuminate\Database\Eloquent\Builder;

class DraftPoolService
{
    /**
     * Liefert ein zufälliges Event-Team,
     * das für diesen Draft verwendet werden darf.
     */
    public function randomTeam(Draft $draft): ?EventTeam
    {
        $query = EventTeam::query()
            ->with([
                'team',
                'event',
                'players.player',
                'players.roles.role',
                'coaches.coach',
            ]);

        $this->applyDifficulty($query, $draft);
        $this->excludePreviouslyOfferedTeams($query, $draft);

        return $query
            ->inRandomOrder()
            ->first();
    }

    /**
     * Filter entsprechend der Schwierigkeit.
     */
    private function applyDifficulty(
        Builder $query,
        Draft $draft
    ): void {
        /*
         * Easy/Normal:
         * nur Tier-1 Events.
         *
         * Hard/Expert/Legend können
         * zusätzlich Tier-2 enthalten.
         */
        if (!$draft->include_t2) {
            $query->whereHas(
                'event',
                function (Builder $eventQuery) {
                    $eventQuery->where(
                        'competitive_level',
                        1
                    );
                }
            );
        }

        $difficulty = config(
            "r6_draft.difficulties.{$draft->difficulty}",
            []
        );

        $minRating =
            $difficulty['min_team_rating']
            ?? null;

        if ($minRating !== null) {
            $query->where(
                'overall_rating',
                '>=',
                $minRating
            );
        }

        /*
         * Nur Teams verwenden,
         * die überhaupt Spieler besitzen.
         */
        $query->whereHas('players');
    }

    /**
     * Bereits angebotene Teams nicht erneut anbieten.
     *
     * Wichtig:
     * EventTeam bedeutet z.B.
     *
     * G2 @ SI 2026
     *
     * und nicht generell "G2".
     *
     * Dadurch kann später z.B.
     * G2 2020 UND G2 2026 vorkommen.
     */
    private function excludePreviouslyOfferedTeams(
        Builder $query,
        Draft $draft
    ): void {
        $usedEventTeamIds = $draft
            ->offers()
            ->pluck('event_team_id');

        if ($usedEventTeamIds->isEmpty()) {
            return;
        }

        $query->whereNotIn(
            'id',
            $usedEventTeamIds
        );
    }
}