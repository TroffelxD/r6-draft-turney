<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use App\Models\DraftPick;
use App\Models\EventTeamPlayer;
use Illuminate\Support\Facades\DB;

class SubstitutePickService
{
    public function __construct(
        private readonly SubstitutePickValidator $validator
    ) {
    }

    public function pick(
        Draft $draft,
        DraftOffer $offer,
        EventTeamPlayer $player
    ): DraftPick {
        return DB::transaction(
            function () use (
                $draft,
                $offer,
                $player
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
                    ->validate(
                        $draft,
                        $offer,
                        $player
                    );

                $pickNumber =
                    $draft
                        ->picks()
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
                            null,

                        'pick_type' =>
                            'substitute',

                        'pick_number' =>
                            $pickNumber,
                    ]);

                $offer->update([
                    'used' =>
                        true,
                ]);

                if (
                    $draft->phase ===
                    'substitute_1'
                ) {
                    $draft->update([
                        'phase' =>
                            'substitute_2',
                    ]);
                } else {
                    /*
                     * Komplett fertig.
                     */
                    $draft->update([
                        'phase' =>
                            'completed',

                        'status' =>
                            'completed',
                    ]);
                }

                return $pick->load([
                    'eventTeamPlayer.player',
                    'eventTeamPlayer.eventTeam.team',
                    'eventTeamPlayer.eventTeam.event',
                ]);
            }
        );
    }
}