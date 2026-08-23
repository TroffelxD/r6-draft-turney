<?php

namespace App\Services\R6Data;

use App\Models\Event;
use App\Models\EventTeam;
use App\Models\Region;
use App\Services\R6Data\Matching\PlayerMatcher;
use App\Services\R6Data\Matching\TeamMatcher;

class RosterImportService
{
    public function __construct(
        private TeamMatcher $teamMatcher,
        private PlayerMatcher $playerMatcher
    ) {
    }

    public function import(
        Event $event,
        array $rosters,
        string $source
    ): void {
        foreach ($rosters as $roster) {

            $team = $this->teamMatcher->findOrCreate(
                name: $roster['team'],
                source: $source,
                externalId: $roster['external_team_id'] ?? null
            );

            $region = null;

            if (!empty($roster['region'])) {
                $region = Region::where(
                    'code',
                    $roster['region']
                )->first();
            }

            $eventTeam = EventTeam::updateOrCreate(
                [
                    'event_id' => $event->id,
                    'team_id' => $team->id,
                ],
                [
                    'region_id' => $region?->id,
                    'placement' => $roster['placement'] ?? null,
                    'roster_verified' => $roster['verified'] ?? false,
                    'data_confidence' => $roster['confidence'] ?? 'unknown',
                    'source_url' => $roster['source_url'] ?? null,
                ]
            );

            foreach ($roster['players'] ?? [] as $playerData) {

                if (empty($playerData['nickname'])) {
                    continue;
                }

                $player = $this->playerMatcher->findOrCreate(
                    nickname: $playerData['nickname'],
                    source: $source,
                    externalId: $playerData['external_id'] ?? null
                );

                $eventTeam->players()->updateOrCreate(
                    [
                        'player_id' => $player->id,
                    ],
                    [
                        'status' => $playerData['status'] ?? 'starter',
                        'primary_role' => $playerData['primary_role'] ?? null,
                        'secondary_role' => $playerData['secondary_role'] ?? null,
                        'is_igl' => $playerData['is_igl'] ?? false,
                    ]
                );
            }
        }
    }
}