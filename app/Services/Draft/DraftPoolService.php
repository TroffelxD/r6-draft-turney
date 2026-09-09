<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\EventTeam;
use Illuminate\Database\Eloquent\Builder;

class DraftPoolService
{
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

    private function applyDifficulty(
        Builder $query,
        Draft $draft
    ): void {
        /*
         * TEMPORÄR:
         *
         * Difficulty- und Rating-Filter
         * werden später wieder aktiviert.
         */

        $query->whereHas(
            'players',
            function (
                Builder $playerQuery
            ): void {
                $playerQuery->where(
                    'status',
                    'starter'
                );
            },
            '>=',
            5
        );
    }

    private function excludePreviouslyOfferedTeams(
        Builder $query,
        Draft $draft
    ): void {
        $usedEventTeamIds = $draft
            ->offers()
            ->pluck(
                'event_team_id'
            );

        if (
            $usedEventTeamIds->isEmpty()
        ) {
            return;
        }

        $query->whereNotIn(
            'id',
            $usedEventTeamIds->all()
        );
    }
}