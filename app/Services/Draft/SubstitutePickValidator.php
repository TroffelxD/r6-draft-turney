<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use App\Models\EventTeamPlayer;
use RuntimeException;

class SubstitutePickValidator
{
    public function validate(
        Draft $draft,
        DraftOffer $offer,
        EventTeamPlayer $player
    ): void {
        if (
            $draft->status !== 'active'
        ) {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }

        if (
            !in_array(
                $draft->phase,
                [
                    'substitute_1',
                    'substitute_2',
                ],
                true
            )
        ) {
            throw new RuntimeException(
                'Substitute draft is not active.'
            );
        }

        if (
            (int) $offer->draft_id
            !==
            (int) $draft->id
        ) {
            throw new RuntimeException(
                'Offer does not belong to this draft.'
            );
        }

        if (
            $offer->phase
            !==
            $draft->phase
        ) {
            throw new RuntimeException(
                'Offer belongs to another draft phase.'
            );
        }

        if ($offer->used) {
            throw new RuntimeException(
                'Offer has already been used.'
            );
        }

        if ($offer->rerolled) {
            throw new RuntimeException(
                'Offer has already been rerolled.'
            );
        }

        if (
            (int) $player->event_team_id
            !==
            (int) $offer->event_team_id
        ) {
            throw new RuntimeException(
                'Player does not belong to the offered team.'
            );
        }

        if (
            $player->overall_rating === null
        ) {
            throw new RuntimeException(
                'Player has no simulator rating.'
            );
        }

        /*
         * Gleiche reale Person darf nicht
         * bereits irgendwo im Draft stehen.
         */
        $alreadyDrafted = $draft
            ->picks()
            ->whereNotNull(
                'event_team_player_id'
            )
            ->whereHas(
                'eventTeamPlayer',
                function (
                    $query
                ) use ($player): void {
                    $query->where(
                        'player_id',
                        $player->player_id
                    );
                }
            )
            ->exists();

        if ($alreadyDrafted || in_array($player->player_id, $draft->coachStandInIds(), true)) {
            throw new RuntimeException(
                'Player has already been drafted.'
            );
        }

        $subCount = $draft
            ->picks()
            ->where(
                'pick_type',
                'substitute'
            )
            ->count();

        if ($subCount >= 2) {
            throw new RuntimeException(
                'Both substitute slots are already filled.'
            );
        }
    }
}