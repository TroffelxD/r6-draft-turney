<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use App\Models\EventTeamCoach;
use RuntimeException;

class CoachPickValidator
{
    public function validate(
        Draft $draft,
        DraftOffer $offer,
        EventTeamCoach $coach
    ): void {
        if (
            $draft->status !== 'active'
        ) {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }

        if (
            $draft->phase !== 'coach'
        ) {
            throw new RuntimeException(
                'Coach draft is not active.'
            );
        }

        if (
            (int) $offer->draft_id
            !==
            (int) $draft->id
        ) {
            throw new RuntimeException(
                'Coach offer does not belong to this draft.'
            );
        }

        if (
            $offer->phase !== 'coach'
        ) {
            throw new RuntimeException(
                'Offer is not a coach offer.'
            );
        }

        if ($offer->used) {
            throw new RuntimeException(
                'Coach offer has already been used.'
            );
        }

        if ($offer->rerolled) {
            throw new RuntimeException(
                'Coach offer has been rerolled.'
            );
        }

        if (
            (int) $coach->event_team_id
            !==
            (int) $offer->event_team_id
        ) {
            throw new RuntimeException(
                'Coach does not belong to the offered team.'
            );
        }

        $alreadyHasCoach = $draft
            ->picks()
            ->where(
                'pick_type',
                'coach'
            )
            ->exists();

        if ($alreadyHasCoach) {
            throw new RuntimeException(
                'A coach has already been drafted.'
            );
        }
    }
}