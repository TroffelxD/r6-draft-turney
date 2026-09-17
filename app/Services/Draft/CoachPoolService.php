<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\EventTeam;

class CoachPoolService
{
    public function randomTeam(
        Draft $draft
    ): ?EventTeam {
        $usedIds = $draft
            ->offers()
            ->where(
                'phase',
                'coach'
            )
            ->pluck(
                'event_team_id'
            );

        return EventTeam::query()
            ->with([
                'team',
                'event',
                'coaches.coach',
            ])
            ->whereHas(
                'coaches'
            )
            ->when(
                $usedIds->isNotEmpty(),
                fn ($query) =>
                    $query->whereNotIn(
                        'id',
                        $usedIds->all()
                    )
            )
            ->inRandomOrder()
            ->first();
    }

    public function rollCandidates(
        Draft $draft,
        EventTeam $winner,
        int $count = 14
    ): array {
        $usedIds = $draft
            ->offers()
            ->where(
                'phase',
                'coach'
            )
            ->pluck(
                'event_team_id'
            );

        $teams = EventTeam::query()
            ->with([
                'team',
                'event',
            ])
            ->whereHas(
                'coaches'
            )
            ->where(
                'id',
                '!=',
                $winner->id
            )
            ->when(
                $usedIds->isNotEmpty(),
                fn ($query) =>
                    $query->whereNotIn(
                        'id',
                        $usedIds->all()
                    )
            )
            ->inRandomOrder()
            ->limit(
                max(
                    1,
                    $count - 1
                )
            )
            ->get();

        $result = $teams
            ->map(
                fn (EventTeam $team) => [
                    'event_team_id' =>
                        $team->id,

                    'team' =>
                        $team
                            ->team
                            ?->name,

                    'event' =>
                        $team
                            ->event
                            ?->name,

                    'year' =>
                        $team
                            ->event
                            ?->year,

                    'rating' =>
                        $team
                            ->overall_rating,
                ]
            )
            ->values()
            ->all();

        /*
         * Das echte Gewinner-Team
         * immer zuletzt.
         */
        $result[] = [
            'event_team_id' =>
                $winner->id,

            'team' =>
                $winner
                    ->team
                    ?->name,

            'event' =>
                $winner
                    ->event
                    ?->name,

            'year' =>
                $winner
                    ->event
                    ?->year,

            'rating' =>
                $winner
                    ->overall_rating,
        ];

        return $result;
    }
}