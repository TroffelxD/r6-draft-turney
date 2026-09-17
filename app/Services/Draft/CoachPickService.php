<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use App\Models\DraftPick;
use App\Models\EventTeamCoach;
use Illuminate\Support\Facades\DB;

class CoachPickService
{
    public function __construct(
        private readonly CoachPickValidator $validator
    ) {
    }

    public function pick(
        Draft $draft,
        DraftOffer $offer,
        EventTeamCoach $coach
    ): DraftPick {
        return DB::transaction(
            function () use (
                $draft,
                $offer,
                $coach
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

                $this->validator->validate(
                    $draft,
                    $offer,
                    $coach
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
                            null,

                        'event_team_coach_id' =>
                            $coach->id,

                        'draft_slot_id' =>
                            null,

                        'pick_type' =>
                            'coach',

                        'pick_number' =>
                            $pickNumber,
                    ]);

                $offer->update([
                    'used' => true,
                ]);

                /*
                 * Danach beginnt Sub 1.
                 */
                $draft->update([
                    'phase' =>
                        'substitute_1',
                ]);

                return $pick->load([
                    'eventTeamCoach.coach',
                    'eventTeamCoach.eventTeam.team',
                    'eventTeamCoach.eventTeam.event',
                ]);
            }
        );
    }
}