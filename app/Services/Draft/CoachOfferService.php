<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use RuntimeException;

class CoachOfferService
{
    public function __construct(
        private readonly CoachPoolService $pool
    ) {
    }

    public function current(
        Draft $draft
    ): DraftOffer {
        if (
            $draft->status !== 'active'
            ||
            $draft->phase !== 'coach'
        ) {
            throw new RuntimeException(
                'Coach draft is not active.'
            );
        }

        $existing = $draft
            ->offers()
            ->where(
                'phase',
                'coach'
            )
            ->where(
                'used',
                false
            )
            ->where(
                'rerolled',
                false
            )
            ->with([
                'eventTeam.team',
                'eventTeam.event',
                'eventTeam.coaches.coach',
            ])
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $eventTeam =
            $this->pool->randomTeam(
                $draft
            );

        if ($eventTeam === null) {
            throw new RuntimeException(
                'No team with a coach is available.'
            );
        }

        $offer = $draft
            ->offers()
            ->create([
                'event_team_id' =>
                    $eventTeam->id,

                'round' =>
                    $draft->current_round,

                'phase' =>
                    'coach',

                'used' =>
                    false,

                'rerolled' =>
                    false,
            ]);

        return $offer->load([
            'eventTeam.team',
            'eventTeam.event',
            'eventTeam.coaches.coach',
        ]);
    }
}