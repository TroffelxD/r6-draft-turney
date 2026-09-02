<?php

namespace App\Services\Draft;

use App\Models\Draft;
use RuntimeException;

class RerollService
{
    public function reroll(
        Draft $draft
    ): void {
        /*
         * Prüfen, ob überhaupt noch
         * Rerolls vorhanden sind.
         */
        if (
            $draft->rerolls_used
            >= $draft->max_rerolls
        ) {
            throw new RuntimeException(
                'No rerolls remaining.'
            );
        }

        /*
         * Aktuelles aktives Offer suchen.
         */
        $offer = $draft
            ->offers()
            ->where(
                'round',
                $draft->current_round
            )
            ->where('used', false)
            ->where('rerolled', false)
            ->latest('id')
            ->first();

        if (!$offer) {
            throw new RuntimeException(
                'No active offer to reroll.'
            );
        }

        /*
         * Altes Offer deaktivieren.
         */
        $offer->update([
            'rerolled' => true,
        ]);

        /*
         * Reroll protokollieren.
         */
        $draft
            ->rerolls()
            ->create([
                'event_team_id' =>
                    $offer->event_team_id,

                'round' =>
                    $draft->current_round,
            ]);

        /*
         * Verbrauch erhöhen.
         */
        $draft->increment(
            'rerolls_used'
        );
    }
}