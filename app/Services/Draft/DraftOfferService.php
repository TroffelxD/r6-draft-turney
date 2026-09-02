<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use RuntimeException;

class DraftOfferService
{
    public function __construct(
        private DraftPoolService $pool
    ) {
    }

    public function current(
        Draft $draft
    ): DraftOffer {
        /*
         * Gibt es für die aktuelle Runde
         * bereits ein aktives Angebot?
         */
        $existing = $draft
            ->offers()
            ->where(
                'round',
                $draft->current_round
            )
            ->where('used', false)
            ->where('rerolled', false)
            ->with([
                'eventTeam.team',
                'eventTeam.event',
                'eventTeam.players.player',
                'eventTeam.players.roles.role',
                'eventTeam.coaches.coach',
            ])
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        /*
         * Neues zufälliges Team bestimmen.
         */
        $team = $this->pool
            ->randomTeam($draft);

        if (!$team) {
            throw new RuntimeException(
                'No eligible draft team found.'
            );
        }

        /*
         * Angebot persistent speichern.
         */
        return $draft
            ->offers()
            ->create([
                'event_team_id' =>
                    $team->id,

                'round' =>
                    $draft->current_round,

                'used' =>
                    false,

                'rerolled' =>
                    false,
            ]);
    }
}