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

    /**
     * Gibt das aktuelle aktive Offer zurück.
     *
     * Falls noch kein Offer für die aktuelle
     * Runde existiert, wird automatisch eines erstellt.
     */
    public function current(
        Draft $draft
    ): DraftOffer {
        $existingOffer = $draft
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

        return $this->createOffer(
            $draft
        );
    }

    /**
     * Erstellt ein neues Offer für
     * die aktuelle Draft-Runde.
     */
    private function createOffer(
        Draft $draft
    ): DraftOffer {
        if ($draft->status !== 'active') {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }

        $eventTeam = $this->pool->randomTeam(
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