<?php

namespace App\Services\Draft;

use App\Models\Draft;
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
        EventTeamPlayer $player,
        DraftSlot $slot
    ): DraftPick {
        $this->validator->validatePlayerPick(
            $draft,
            $player,
            $slot
        );

        return DB::transaction(
            function () use (
                $draft,
                $player,
                $slot
            ): DraftPick {
                $pickNumber = $draft
                    ->picks()
                    ->where(
                        'pick_type',
                        'player'
                    )
                    ->count() + 1;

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
                 * Das aktuelle Offer wurde benutzt
                 * und darf danach nicht erneut
                 * ausgewählt werden.
                 */
                $draft
                    ->offers()
                    ->where(
                        'round',
                        $draft->current_round
                    )
                    ->where(
                        'used',
                        false
                    )
                    ->where(
                        'rerolled',
                        false
                    )
                    ->update([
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
         * Aktuell besteht das aktive
         * Roster aus 5 Spielern.
         */
        if ($playerCount >= 5) {
            $draft->update([
                'status' =>
                    'players_complete',
            ]);

            return;
        }

        /*
         * Nächste Draft-Runde.
         *
         * Das neue Offer wird nicht sofort
         * hier erzeugt. Das übernimmt
         * DraftOfferService beim nächsten
         * GET /offer.
         */
        $draft->increment(
            'current_round'
        );
    }
}