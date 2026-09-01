<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftPick;
use App\Models\EventTeamPlayer;
use App\Models\Role;

class DraftPickService
{
    public function __construct(
        private DraftPickValidator $validator
    ) {
    }

    public function pickPlayer(
        Draft $draft,
        EventTeamPlayer $player,
        Role $role
    ): DraftPick {
        $this->validator->validatePlayerPick(
            $draft,
            $player,
            $role
        );

        $pickNumber =
            $draft->picks()
                ->where(
                    'pick_type',
                    'player'
                )
                ->count()
            + 1;

        $pick = $draft->picks()->create([
            'event_team_player_id' =>
                $player->id,

            'role_id' =>
                $role->id,

            'pick_type' =>
                'player',

            'pick_number' =>
                $pickNumber,
        ]);

        $draft->increment(
            'current_round'
        );

        return $pick;
    }
}