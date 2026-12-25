<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\EventTeam;
use Illuminate\Database\Eloquent\Builder;

class SubstitutePoolService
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
            ]);

        /*
         * Team muss mindestens einen
         * draftbaren Bench-Spieler haben.
         */
        $query->whereHas(
            'players',
            function (
                Builder $playerQuery
            ) use ($draft): void {
                $this->applyPlayerEligibility(
                    $playerQuery,
                    $draft
                );
            }
        );

        /*
         * Bereits in der aktuellen
         * Substitute-Phase angebotene Teams
         * nicht erneut anbieten.
         */
        $usedTeamIds = $draft
            ->offers()
            ->whereIn(
                'phase',
                [
                    'substitute_1',
                    'substitute_2',
                ]
            )
            ->pluck(
                'event_team_id'
            );

        if ($usedTeamIds->isNotEmpty()) {
            $query->whereNotIn(
                'id',
                $usedTeamIds->all()
            );
        }

        return $query
            ->inRandomOrder()
            ->first();
    }

    public function rollCandidates(
        Draft $draft,
        EventTeam $winner,
        int $count = 14
    ): array {
        $query = EventTeam::query()
            ->with([
                'team',
                'event',
            ]);

        $query->whereHas(
            'players',
            function (
                Builder $playerQuery
            ) use ($draft): void {
                $this->applyPlayerEligibility(
                    $playerQuery,
                    $draft
                );
            }
        );

        $usedTeamIds = $draft
            ->offers()
            ->whereIn(
                'phase',
                [
                    'substitute_1',
                    'substitute_2',
                ]
            )
            ->pluck(
                'event_team_id'
            );

        $query->where(
            'id',
            '!=',
            $winner->id
        );

        if ($usedTeamIds->isNotEmpty()) {
            $query->whereNotIn(
                'id',
                $usedTeamIds->all()
            );
        }

        $teams = $query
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
                fn (
                    EventTeam $team
                ) => $this->candidateData(
                    $team
                )
            )
            ->values()
            ->all();

        /*
         * Gewinner immer zuletzt.
         */
        $result[] =
            $this->candidateData(
                $winner
            );

        return $result;
    }

    public function eligiblePlayers(
        Draft $draft,
        EventTeam $eventTeam
    ) {
        $query = $eventTeam
            ->players()
            ->getQuery()
            ->with([
                'player',
                'roles.role',
            ]);

        $this->applyPlayerEligibility(
            $query,
            $draft
        );

        return $query->get();
    }

    private function applyPlayerEligibility(
        Builder $query,
        Draft $draft
    ): void {
        /*
         * Bereits gedraftete reale Spieler
         * über player_id ausschließen.
         *
         * Wichtig:
         * So kann dieselbe Person nicht über
         * ein anderes Event erneut auftauchen.
         */
        $draftedPlayerIds = $draft
            ->picks()
            ->whereNotNull(
                'event_team_player_id'
            )
            ->with(
                'eventTeamPlayer'
            )
            ->get()
            ->pluck(
                'eventTeamPlayer.player_id'
            )
            ->merge($draft->coachStandInIds())
            ->filter()
            ->unique()
            ->values();

        $query
            ->whereNotNull(
                'overall_rating'
            )
            ->whereIn(
                'status',
                [
                    'starter',
                    'substitute',
                    'standin',
                ]
            );

        if (
            $draftedPlayerIds
                ->isNotEmpty()
        ) {
            $query->whereNotIn(
                'player_id',
                $draftedPlayerIds->all()
            );
        }
    }

    private function candidateData(
        EventTeam $eventTeam
    ): array {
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