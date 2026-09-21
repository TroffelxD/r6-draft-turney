<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use RuntimeException;

class SubstituteOfferService
{
    public function __construct(
        private readonly SubstitutePoolService $pool
    ) {
    }

    public function current(
        Draft $draft
    ): DraftOffer {
        if (
            $draft->status !== 'active'
            ||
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

        $existing = $draft
            ->offers()
            ->where(
                'phase',
                $draft->phase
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
                'No substitute team available.'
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
                    $draft->phase,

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
        ]);
    }
}