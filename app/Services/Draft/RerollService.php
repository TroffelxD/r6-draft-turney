<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\EventTeam;
use RuntimeException;

class RerollService
{
    public function reroll(
        Draft $draft,
        EventTeam $team
    ): void {
        if (
            $draft->rerolls_used
            >= $draft->max_rerolls
        ) {
            throw new RuntimeException(
                'No rerolls remaining.'
            );
        }

        $draft->rerolls()->create([
            'event_team_id' => $team->id,
            'round' => $draft->current_round,
        ]);

        $draft->increment(
            'rerolls_used'
        );
    }
}