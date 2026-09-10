<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftOffer;
use App\Models\DraftSlot;
use App\Models\EventTeamPlayer;
use RuntimeException;

class DraftPickValidator
{
    public function validatePlayerPick(
        Draft $draft,
        DraftOffer $offer,
        EventTeamPlayer $player,
        DraftSlot $slot
    ): void {
        if ($draft->status !== 'active') {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }

        /*
         * Offer gehört zu diesem Draft?
         */
        if (
            (int) $offer->draft_id !==
            (int) $draft->id
        ) {
            throw new RuntimeException(
                sprintf(
                    'Offer #%d belongs to draft #%d, not draft #%d.',
                    $offer->id,
                    $offer->draft_id,
                    $draft->id
                )
            );
        }

        /*
         * Richtige Runde?
         */
        if (
            (int) $offer->round !==
            (int) $draft->current_round
        ) {
            throw new RuntimeException(
                sprintf(
                    'Offer round %d does not match draft round %d.',
                    $offer->round,
                    $draft->current_round
                )
            );
        }

        if ($offer->used) {
            throw new RuntimeException(
                sprintf(
                    'Offer #%d has already been used.',
                    $offer->id
                )
            );
        }

        if ($offer->rerolled) {
            throw new RuntimeException(
                sprintf(
                    'Offer #%d has already been rerolled.',
                    $offer->id
                )
            );
        }

        /*
         * Spieler muss zum angebotenen
         * historischen Team gehören.
         */
        if (
            (int) $player->event_team_id !==
            (int) $offer->event_team_id
        ) {
            throw new RuntimeException(
                'Player does not belong to the displayed team.'
            );
        }

        if (
            $player->status !==
            'starter'
        ) {
            throw new RuntimeException(
                'Only starters can be drafted.'
            );
        }

        if (
            $player->overall_rating ===
            null
        ) {
            throw new RuntimeException(
                'Player has no simulator rating.'
            );
        }

        /*
         * Spieler bereits gedraftet?
         */
        $playerAlreadyPicked =
            $draft
                ->picks()
                ->where(
                    'pick_type',
                    'player'
                )
                ->where(
                    'event_team_player_id',
                    $player->id
                )
                ->exists();

        if ($playerAlreadyPicked) {
            throw new RuntimeException(
                'Player has already been drafted.'
            );
        }

        /*
         * Slot bereits belegt?
         */
        $slotAlreadyFilled =
            $draft
                ->picks()
                ->where(
                    'pick_type',
                    'player'
                )
                ->where(
                    'draft_slot_id',
                    $slot->id
                )
                ->exists();

        if ($slotAlreadyFilled) {
            throw new RuntimeException(
                'Draft slot has already been filled.'
            );
        }

        $this->validateRoleEligibility(
            $player,
            $slot
        );
    }

    private function validateRoleEligibility(
        EventTeamPlayer $player,
        DraftSlot $slot
    ): void {
        $slot->loadMissing(
            'requiredRole'
        );

        $requiredRole =
            $slot->requiredRole;

        if ($requiredRole === null) {
            throw new RuntimeException(
                'Required role was not found.'
            );
        }

        /*
         * Historisch gepflegte Rollen.
         */
        $explicitRoles = $player
            ->roles()
            ->where(
                'is_eligible',
                true
            )
            ->with('role')
            ->get()
            ->pluck(
                'role.slug'
            )
            ->filter();

        /*
         * Zusätzlich die zwei stärksten
         * Role-Ratings.
         */
        $ratingRoles = collect([
            'entry' =>
                $player->entry_rating,

            'flex' =>
                $player->flex_rating,

            'support' =>
                $player->support_rating,

            'igl' =>
                $player->igl_rating,
        ])
            ->filter(
                fn ($rating) =>
                    $rating !== null
            )
            ->sortDesc()
            ->take(2)
            ->keys();

        $allowedRoles =
            $explicitRoles
                ->merge(
                    $ratingRoles
                );

        /*
         * Historischer IGL:
         * IGL-Slot immer erlauben.
         */
        if ($player->is_igl) {
            $allowedRoles->push(
                'igl'
            );
        }

        $allowedRoles =
            $allowedRoles
                ->unique()
                ->values();

        if (
            $allowedRoles->contains(
                $requiredRole->slug
            )
        ) {
            return;
        }

        throw new RuntimeException(
            sprintf(
                '%s cannot be drafted as %s.',
                $player
                    ->player
                    ?->nickname
                    ?? 'Player',
                $requiredRole->name
            )
        );
    }
}