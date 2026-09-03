<?php

namespace App\Services\Draft;

use App\Models\Draft;
use RuntimeException;

class RerollService
{
    public function reroll(
        Draft $draft
    ): void {
        if ($draft->status !== 'active') {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }

        if (
            $draft->rerolls_used
            >= $draft->max_rerolls
        ) {
            throw new RuntimeException(
                'No rerolls remaining.'
            );
        }

        $currentOffer = $draft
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
            ->latest('id')
            ->first();

        if ($currentOffer === null) {
            throw new RuntimeException(
                'No active offer to reroll.'
            );
        }

        $currentOffer->update([
            'rerolled' => true,
        ]);

        $draft
            ->rerolls()
            ->create([
                'event_team_id' =>
                    $currentOffer->event_team_id,

                'round' =>
                    $draft->current_round,
            ]);

        $draft->increment(
            'rerolls_used'
        );
    }
}