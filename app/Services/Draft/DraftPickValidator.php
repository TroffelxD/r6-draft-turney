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
        $this->validateDraftStatus($draft);

        $this->validateOffer(
            $draft,
            $offer
        );

        $this->validatePlayerBelongsToOffer(
            $offer,
            $player
        );

        $this->validateStarter(
            $player
        );

        $this->validatePlayerRating(
            $player
        );

        $this->validateDuplicatePlayer(
            $draft,
            $player
        );

        $this->validateSlot(
            $draft,
            $slot
        );

        $this->validateRoleEligibility(
            $player,
            $slot
        );
    }

    private function validateDraftStatus(
        Draft $draft
    ): void {
        if ($draft->status !== 'active') {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }
    }

    private function validateOffer(
        Draft $draft,
        DraftOffer $offer
    ): void {
        if (
            (int) $offer->draft_id !==
            (int) $draft->id
        ) {
            throw new RuntimeException(
                'Draft offer does not belong to this draft.'
            );
        }

        if (
            (int) $offer->round !==
            (int) $draft->current_round
        ) {
            throw new RuntimeException(
                'Draft offer belongs to another round.'
            );
        }

        if ($offer->used) {
            throw new RuntimeException(
                'Draft offer has already been used.'
            );
        }

        if ($offer->rerolled) {
            throw new RuntimeException(
                'Draft offer has already been rerolled.'
            );
        }
    }

    private function validatePlayerBelongsToOffer(
        DraftOffer $offer,
        EventTeamPlayer $player
    ): void {
        if (
            (int) $player->event_team_id !==
            (int) $offer->event_team_id
        ) {
            throw new RuntimeException(
                'Player does not belong to the displayed team.'
            );
        }
    }

    private function validateStarter(
        EventTeamPlayer $player
    ): void {
        if ($player->status !== 'starter') {
            throw new RuntimeException(
                'Only starters can be drafted.'
            );
        }
    }

    private function validatePlayerRating(
        EventTeamPlayer $player
    ): void {
        if ($player->overall_rating === null) {
            throw new RuntimeException(
                'Player has no simulator rating.'
            );
        }
    }

    private function validateDuplicatePlayer(
        Draft $draft,
        EventTeamPlayer $player
    ): void {
        $exists = $draft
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

        if ($exists) {
            throw new RuntimeException(
                'Player has already been drafted.'
            );
        }
    }

    private function validateSlot(
        Draft $draft,
        DraftSlot $slot
    ): void {
        if (
            $slot->required_role_id === null
        ) {
            throw new RuntimeException(
                'Draft slot has no required role.'
            );
        }

        $filled = $draft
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

        if ($filled) {
            throw new RuntimeException(
                'Draft slot has already been filled.'
            );
        }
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
         * Historische Eligibility.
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
            ->filter()
            ->values();
    
        /*
         * Zwei stärkste Role Ratings.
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
         * Historischer IGL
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
                '%s is not eligible for %s.',
                $player->player?->nickname
                    ?? 'Player',
    
                $requiredRole->name
            )
        );
    }
}