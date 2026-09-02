<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftSlot;
use App\Models\EventTeamPlayer;
use RuntimeException;

class DraftPickValidator
{
    public function validatePlayerPick(
        Draft $draft,
        EventTeamPlayer $player,
        DraftSlot $slot
    ): void {
        if ($draft->status !== 'active') {
            throw new RuntimeException(
                'Player draft is already finished.'
            );
        }

        $playerAlreadyPicked = $draft
            ->picks()
            ->where(
                'event_team_player_id',
                $player->id
            )
            ->exists();

        if ($playerAlreadyPicked) {
            throw new RuntimeException(
                'Player already drafted.'
            );
        }

        $slotAlreadyOccupied = $draft
            ->picks()
            ->where(
                'draft_slot_id',
                $slot->id
            )
            ->exists();

        if ($slotAlreadyOccupied) {
            throw new RuntimeException(
                'Draft slot already occupied.'
            );
        }

        $requiredRole =
            $slot->requiredRole;

        if (!$requiredRole) {
            throw new RuntimeException(
                'Draft slot has no required role.'
            );
        }

        $eligible = $player
            ->roles()
            ->where(
                'role_id',
                $requiredRole->id
            )
            ->where(
                'is_eligible',
                true
            )
            ->exists();

        if (!$eligible) {
            throw new RuntimeException(
                sprintf(
                    '%s is not eligible for %s.',
                    $player->player->nickname,
                    $slot->name
                )
            );
        }
        $currentOffer = $draft
            ->offers()
            ->where(
                'round',
                $draft->current_round
            )
            ->where('used', false)
            ->where('rerolled', false)
            ->latest('id')
            ->first();
        
        if (!$currentOffer) {
            throw new RuntimeException(
                'No active offer exists.'
            );
        }
        
        if (
            $player->event_team_id
            !== $currentOffer->event_team_id
        ) {
            throw new RuntimeException(
                'Player does not belong to the current draft offer.'
            );
        }
    }
}