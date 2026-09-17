<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use App\Models\DraftPick;
use App\Models\DraftSlot;
use App\Models\EventTeamPlayer;
use Illuminate\Support\Facades\DB;

class DraftPickService
{
    public function __construct(
        private readonly DraftPickValidator $validator
    ) {
    }

    public function pickPlayer(
        Draft $draft,
        DraftOffer $offer,
        EventTeamPlayer $player,
        DraftSlot $slot
    ): DraftPick {
        return DB::transaction(
            function () use (
                $draft,
                $offer,
                $player,
                $slot
            ): DraftPick {

                $draft = Draft::query()
                    ->lockForUpdate()
                    ->findOrFail(
                        $draft->id
                    );

                $offer = DraftOffer::query()
                    ->lockForUpdate()
                    ->findOrFail(
                        $offer->id
                    );

                $this->validator
                    ->validatePlayerPick(
                        $draft,
                        $offer,
                        $player,
                        $slot
                    );

                $pickNumber =
                    $draft
                        ->picks()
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

                        'event_team_coach_id' =>
                            null,

                        'draft_slot_id' =>
                            $slot->id,

                        'pick_type' =>
                            'player',

                        'pick_number' =>
                            $pickNumber,
                    ]);

                /*
                 * Genau das angeklickte Offer
                 * als verbraucht markieren.
                 */
                $offer->update([
                    'used' => true,
                ]);

                $this->advanceDraft(
                    $draft
                );

                return $pick->load([
                    'eventTeamPlayer.player',
                    'eventTeamPlayer.eventTeam.team',
                    'eventTeamPlayer.eventTeam.event',
                    'draftSlot.requiredRole',
                ]);
            }
        );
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
    
        /*
         * 5 aktive Spieler vorhanden:
         *
         * Draft bleibt aktiv,
         * aber Phase wechselt zu Coach.
         */
        if ($playerCount >= 5) {
            $draft->update([
                'status' => 'active',
                'phase' => 'coach',
            ]);
    
            return;
        }
    
        $draft->increment(
            'current_round'
        );
    }
}