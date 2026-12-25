<?php

namespace App\Services\R6Data;

use App\Models\Event;
use App\Models\EventTeam;
use App\Models\EventTeamPlayer;
use App\Models\Region;
use App\Services\R6Data\Matching\CoachMatcher;
use App\Services\R6Data\Matching\PlayerMatcher;
use App\Services\R6Data\Matching\TeamMatcher;

class RosterImportService
{
    public function __construct(
        private TeamMatcher $teamMatcher,
        private PlayerMatcher $playerMatcher,
        private CoachMatcher $coachMatcher
    ) {
    }

    public function import(
        Event $event,
        array $rosters,
        string $source
    ): void {
        foreach ($rosters as $roster) {
            if (empty($roster['team'])) {
                continue;
            }

            $team = $this->teamMatcher->findOrCreate(
                name: $roster['team'],
                source: $source,
                externalId:
                    $roster['external_team_id']
                    ?? null
            );

            $region = null;

            if (!empty($roster['region'])) {
                $region = Region::query()
                    ->where(
                        'code',
                        $roster['region']
                    )
                    ->first();
            }

            $eventTeam =
                EventTeam::updateOrCreate(
                    [
                        'event_id' =>
                            $event->id,

                        'team_id' =>
                            $team->id,
                    ],
                    [
                        'region_id' =>
                            $region?->id,

                        'placement' =>
                            $roster[
                                'placement'
                            ] ?? null,

                        'roster_verified' =>
                            $roster[
                                'verified'
                            ] ?? false,

                        'data_confidence' =>
                            $roster[
                                'confidence'
                            ] ?? 'unknown',

                        'historical_name' => $roster['team'],
                        'logo_url' => $roster['logo_url'] ?? null,
                        'source_url' =>
                            $roster[
                                'source_url'
                            ] ?? null,
                    ]
                );

            /*
             * Starter
             */
            foreach (
                $roster['players'] ?? []
                as $playerData
            ) {
                $this->importPlayer(
                    eventTeam: $eventTeam,
                    playerData: $playerData,
                    source: $source,
                    defaultStatus: 'starter'
                );
            }

            /*
             * Substitutes / Stand-ins
             */
            foreach (
                $roster['substitutes']
                    ?? []
                as $playerData
            ) {
                $this->importPlayer(
                    eventTeam: $eventTeam,
                    playerData: $playerData,
                    source: $source,
                    defaultStatus:
                        'substitute'
                );
            }

            /*
             * Coaches
             */
            foreach (
                $roster['coaches'] ?? []
                as $coachData
            ) {
                if (
                    empty(
                        $coachData[
                            'nickname'
                        ]
                    )
                ) {
                    continue;
                }

                $coach =
                    $this
                        ->coachMatcher
                        ->findOrCreate(
                            nickname:
                                $coachData[
                                    'nickname'
                                ],

                            source:
                                $source,

                            externalId:
                                $coachData[
                                    'external_id'
                                ] ?? null
                        );

                $eventTeam
                    ->coaches()
                    ->updateOrCreate(
                        [
                            'coach_id' =>
                                $coach->id,

                            'role' =>
                                $coachData[
                                    'role'
                                ]
                                ?? 'coach',
                        ],
                        array_intersect_key($coachData, array_flip(['source_url', 'portrait_url', 'active_from', 'active_until']))
                    );
            }
        }
    }

    private function importPlayer(
        EventTeam $eventTeam,
        array $playerData,
        string $source,
        string $defaultStatus
    ): void {
        if (
            empty(
                $playerData[
                    'nickname'
                ]
            )
        ) {
            return;
        }

        $player =
            $this
                ->playerMatcher
                ->findOrCreate(
                    nickname:
                        $playerData[
                            'nickname'
                        ],

                    source:
                        $source,

                    externalId:
                        $playerData[
                            'external_id'
                        ] ?? null
                );

        /*
         * Verhindert, dass ein bereits
         * importierter Starter später durch
         * einen Substitute-Eintrag überschrieben
         * wird.
         */
        $existing =
            $eventTeam
                ->players()
                ->where(
                    'player_id',
                    $player->id
                )
                ->first();

        if (
            $existing !== null
            &&
            $existing->status ===
                'starter'
            &&
            $defaultStatus !==
                'starter'
        ) {
            return;
        }

        $status =
            $playerData['status']
            ?? $defaultStatus;

        $eventTeam
            ->players()
            ->updateOrCreate(
                [
                    'player_id' =>
                        $player->id,
                ],
                [
                    ...array_intersect_key($playerData, array_flip(['draft_role', 'role_source', 'role_source_url'])),
                    'portrait_url' => $playerData['portrait_url'] ?? null,
                    'status' =>
                        $status,

                    'primary_role' =>
                        $playerData[
                            'primary_role'
                        ] ?? null,

                    'secondary_role' =>
                        $playerData[
                            'secondary_role'
                        ] ?? null,

                    'is_igl' =>
                        $playerData[
                            'is_igl'
                        ] ?? false,
                ]
            );
    }
}