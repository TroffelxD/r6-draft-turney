<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\Event;
use App\Models\EventTeam;
use Illuminate\Database\Eloquent\Builder;

class DraftPoolService
{
    public function randomTeam(
        Draft $draft
    ): ?EventTeam {
        $query = $this->eligibleQuery(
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

    public function rollCandidates(
        Draft $draft,
        EventTeam $winner,
        int $count = 14
    ): array {
        $count = max(
            2,
            $count
        );

        $query = $this->eligibleQuery(
            $draft
        );

        /*
         * Bereits verwendete Teams nicht
         * erneut als Fake-Roll-Kandidaten.
         */
        $this->excludePreviouslyOfferedTeams(
            $query,
            $draft
        );

        $candidates = $query
            ->where(
                'id',
                '!=',
                $winner->id
            )
            ->inRandomOrder()
            ->limit(
                $count - 1
            )
            ->get();

        $result = $candidates
            ->map(
                fn (
                    EventTeam $eventTeam
                ) => $this->candidateData(
                    $eventTeam
                )
            )
            ->values()
            ->all();

        /*
         * Das echte vom Backend ausgewählte
         * Team IMMER an das Ende setzen.
         */
        $result[] = $this->candidateData(
            $winner
        );

        return $result;
    }

    private function eligibleQuery(
        Draft $draft
    ): Builder {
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

        return $query;
    }

    private function applyDifficulty(
        Builder $query,
        Draft $draft
    ): void {
        $difficulty = config(
            "r6_draft.difficulties.{$draft->difficulty}",
            []
        );

        $query->whereNotNull(
            'overall_rating'
        );

        /*
         * Nur vollständige Lineups.
         */
        $query->whereHas(
            'players',
            function (
                Builder $playerQuery
            ): void {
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

        $minTeamRating =
            $difficulty[
                'min_team_rating'
            ] ?? null;

        if ($minTeamRating !== null) {
            $query->where(
                'overall_rating',
                '>=',
                $minTeamRating
            );
        }

        /*
         * Easy / Normal:
         * nur T1, falls T1-Daten vorhanden.
         */
        if (
            !$draft->include_t2
            && $this->hasTierOneData()
        ) {
            $query->whereHas(
                'event',
                function (
                    Builder $eventQuery
                ): void {
                    $eventQuery->where(
                        'competitive_level',
                        1
                    );
                }
            );
        }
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

    private function hasTierOneData(): bool
    {
        return Event::query()
            ->where(
                'competitive_level',
                1
            )
            ->exists();
    }

    private function candidateData(
        EventTeam $eventTeam
    ): array {
        $eventTeam->loadMissing([
            'team',
            'event',
        ]);

        return [
            'event_team_id' =>
                $eventTeam->id,
            'logo_url' => $eventTeam->logo_url,

            'team' =>
                $eventTeam
                    ->displayName(),

            'event' =>
                $eventTeam
                    ->event
                    ?->name,

            'year' =>
                $eventTeam
                    ->event
                    ?->year,

            'rating' =>
                $eventTeam
                    ->overall_rating,
        ];
    }
}