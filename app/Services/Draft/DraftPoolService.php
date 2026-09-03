<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\EventTeam;
use Illuminate\Database\Eloquent\Builder;

class DraftPoolService
{
    /**
     * Liefert ein zufälliges EventTeam,
     * das für diesen Draft verwendet werden darf.
     */
    public function randomTeam(
        Draft $draft
    ): ?EventTeam {
        $query = EventTeam::query()
            ->with([
                'team',
                'event',
                'players.player',
                'players.roles.role',
                'coaches.coach',
            ]);

        $this->applyDifficulty(
            $query,
            $draft
        );

        $this->excludePreviouslyOfferedTeams(
            $query,
            $draft
        );

        return $query
            ->inRandomOrder()
            ->first();
    }

    /**
     * Schwierigkeit auf den Draft-Pool anwenden.
     */
    private function applyDifficulty(
        Builder $query,
        Draft $draft
    ): void {
        $difficulty = config(
            "r6_draft.difficulties.{$draft->difficulty}",
            []
        );

        /*
         * Falls Tier 2 nicht erlaubt ist,
         * nur Competitive Level 1.
         */
        if (!$draft->include_t2) {
            $query->whereHas(
                'event',
                function (Builder $eventQuery): void {
                    $eventQuery->where(
                        'competitive_level',
                        1
                    );
                }
            );
        }

        /*
         * Mindest-Teamrating abhängig
         * von der Difficulty.
         */
        $minTeamRating =
            $difficulty['min_team_rating']
            ?? null;

        if ($minTeamRating !== null) {
            $query->where(
                'overall_rating',
                '>=',
                $minTeamRating
            );
        }

        /*
         * Es müssen überhaupt Spieler
         * für dieses EventTeam existieren.
         */
        $query->whereHas(
            'players'
        );

        /*
         * Für den aktiven Player-Draft
         * sollte das Team mindestens
         * 5 Starter besitzen.
         */
        $query->whereHas(
            'players',
            function (Builder $playerQuery): void {
                $playerQuery
                    ->where(
                        'status',
                        'starter'
                    )
                    ->whereNotNull(
                        'overall_rating'
                    );
            },
            '>=',
            5
        );
    }

    /**
     * EventTeams ausschließen,
     * die diesem Draft bereits angeboten wurden.
     */
    private function excludePreviouslyOfferedTeams(
        Builder $query,
        Draft $draft
    ): void {
        $usedEventTeamIds = $draft
            ->offers()
            ->pluck(
                'event_team_id'
            );

        if ($usedEventTeamIds->isEmpty()) {
            return;
        }

        $query->whereNotIn(
            'id',
            $usedEventTeamIds->all()
        );
    }
}