<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\EventTeamPlayer;
use App\Models\Role;
use RuntimeException;

class DraftPickValidator
{
    public function validatePlayerPick(
        Draft $draft,
        EventTeamPlayer $player,
        Role $role
    ): void {
        /*
         * Spieler bereits gedraftet?
         */
        $alreadyPicked = $draft
            ->picks()
            ->where(
                'event_team_player_id',
                $player->id
            )
            ->exists();

        if ($alreadyPicked) {
            throw new RuntimeException(
                'Player already drafted.'
            );
        }

        /*
         * Rolle überhaupt erlaubt?
         */
        $eligible = $player
            ->roles()
            ->where(
                'role_id',
                $role->id
            )
            ->where(
                'is_eligible',
                true
            )
            ->exists();

        if (!$eligible) {
            throw new RuntimeException(
                'Player is not eligible for this role.'
            );
        }

        /*
         * Slot bereits besetzt?
         */
        $slotExists = $draft
            ->picks()
            ->where(
                'pick_type',
                'player'
            )
            ->where(
                'role_id',
                $role->id
            )
            ->exists();

        if ($slotExists) {
            throw new RuntimeException(
                'Draft role already occupied.'
            );
        }
    }
}