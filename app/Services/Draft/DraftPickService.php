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
                /*
                 * Draft und Offer während
                 * des Picks sperren.
                 */
                $lockedDraft =
                    Draft::query()
                        ->whereKey(
                            $draft->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $lockedOffer =
                    DraftOffer::query()
                        ->whereKey(
                            $offer->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                /*
                 * Erst NACH Lock validieren.
                 */
                $this->validator
                    ->validatePlayerPick(
                        $lockedDraft,
                        $lockedOffer,
                        $player,
                        $slot
                    );

                $pickNumber =
                    $lockedDraft
                        ->picks()
                        ->where(
                            'pick_type',
                            'player'
                        )
                        ->count()
                    + 1;

                $pick =
                    $lockedDraft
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
                 * Exakt DAS Offer verbrauchen,
                 * das im Frontend angezeigt wurde.
                 */
                $lockedOffer->update([
                    'used' => true,
                ]);

                $this->advanceDraft(
                    $lockedDraft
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
        $playerCount =
            $draft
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