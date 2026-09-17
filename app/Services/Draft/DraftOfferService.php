<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use RuntimeException;

class DraftOfferService
{
    public function __construct(
        private readonly DraftPoolService $pool
    ) {
    }

    public function current(
        Draft $draft
    ): DraftOffer {
        if (
            $draft->status !== 'active'
            ||
            $draft->phase !== 'players'
        ) {
            throw new RuntimeException(
                'Player draft is not active.'
            );
        }

        $existingOffer = $draft
            ->offers()
            ->where(
                'phase',
                'players'
            )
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
            ->with([
                'eventTeam.team',
                'eventTeam.event',
                'eventTeam.players.player',
                'eventTeam.players.roles.role',
                'eventTeam.coaches.coach',
            ])
            ->latest('id')
            ->first();

        if ($existingOffer !== null) {
            return $existingOffer;
        }

        $eventTeam =
            $this->pool->randomTeam(
                $draft
            );

        if ($eventTeam === null) {
            throw new RuntimeException(
                'No eligible draft team found.'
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
                    'players',

                'used' =>
                    false,

                'rerolled' =>
                    false,
            ]);

        return $offer->load([
            'eventTeam.team',
            'eventTeam.event',
            'eventTeam.players.player',
            'eventTeam.players.roles.role',
            'eventTeam.coaches.coach',
        ]);
    }
}