<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftPick;
use App\Models\DraftSlot;
use App\Models\EventTeamPlayer;

class DraftPickService
{
    public function __construct(
        private DraftPickValidator $validator
    ) {
    }

    public function pickPlayer(
        Draft $draft,
        EventTeamPlayer $player,
        DraftSlot $slot
    ): DraftPick {
        $this->validator
            ->validatePlayerPick(
                $draft,
                $player,
                $slot
            );

        $pickNumber =
            $draft->picks()
                ->where(
                    'pick_type',
                    'player'
                )
                ->count()
            + 1;

        $pick = $draft
            ->picks()
            ->create([
                'event_team_player_id' =>
                    $player->id,

                'draft_slot_id' =>
                    $slot->id,

                'pick_type' =>
                    'player',

                'pick_number' =>
                    $pickNumber,
            ]);

        $this->advanceDraft(
            $draft
        );

        return $pick;
    }

    private function advanceDraft(
        Draft $draft
    ): void {
        $playerCount = $draft
            ->picks()
            ->where(
                'pick_type',
                'player'
            )
            ->count();

        if ($playerCount >= 5) {
            $draft->update([
                'status' =>
                    'players_complete',
            ]);

            return;
        }

        $draft->increment(
            'current_round'
        );
    }
}