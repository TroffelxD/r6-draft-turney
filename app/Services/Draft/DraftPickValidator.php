<?php

namespace App\Services\Draft;

use App\Models\Draft;
use App\Models\DraftSlot;
use App\Models\EventTeamPlayer;
use RuntimeException;

class DraftPickValidator
{
    public function validatePlayerPick(
        Draft $draft,
        EventTeamPlayer $player,
        DraftSlot $slot
    ): void {
        $this->validateDraftStatus(
            $draft
        );

        $this->validateCurrentOffer(
            $draft,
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

    /**
     * Der Player-Draft muss aktiv sein.
     */
    private function validateDraftStatus(
        Draft $draft
    ): void {
        if ($draft->status !== 'active') {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }
    }

    /**
     * Der Spieler muss aus dem aktuell
     * angebotenen historischen Team stammen.
     *
     * Dadurch kann niemand einfach eine beliebige
     * event_team_player_id an die API schicken.
     */
    private function validateCurrentOffer(
        Draft $draft,
        EventTeamPlayer $player
    ): void {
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
                'No active draft offer exists.'
            );
        }

        if (
            (int) $player->event_team_id
            !== (int) $currentOffer->event_team_id
        ) {
            throw new RuntimeException(
                'Player does not belong to the current draft offer.'
            );
        }
    }

    /**
     * Im normalen Player-Draft dürfen
     * nur Starter gewählt werden.
     */
    private function validateStarter(
        EventTeamPlayer $player
    ): void {
        if ($player->status !== 'starter') {
            throw new RuntimeException(
                'Only starters can be drafted as active players.'
            );
        }
    }

    /**
     * Spieler ohne berechnetes Rating
     * dürfen nicht in den Simulator.
     */
    private function validatePlayerRating(
        EventTeamPlayer $player
    ): void {
        if ($player->overall_rating === null) {
            throw new RuntimeException(
                'Player has no simulator rating.'
            );
        }
    }

    /**
     * Dieselbe historische Player-Version
     * darf nicht zweimal gedraftet werden.
     */
    private function validateDuplicatePlayer(
        Draft $draft,
        EventTeamPlayer $player
    ): void {
        $alreadyPicked = $draft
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

        if ($alreadyPicked) {
            throw new RuntimeException(
                'Player has already been drafted.'
            );
        }
    }

    /**
     * Prüft den gewünschten Draft-Slot.
     *
     * Beispiele:
     * entry_1
     * entry_2
     * flex
     * support
     * igl
     */
    private function validateSlot(
        Draft $draft,
        DraftSlot $slot
    ): void {
        if ($slot->required_role_id === null) {
            throw new RuntimeException(
                'Draft slot has no required role.'
            );
        }

        $slotAlreadyFilled = $draft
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
    }

    /**
     * Prüft, ob der Spieler für die Rolle
     * des ausgewählten Slots zugelassen ist.
     *
     * Die Informationen kommen aus:
     *
     * event_team_player_roles
     */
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
                'Required role for draft slot was not found.'
            );
        }

        /*
         * IGL-Wildcard:
         *
         * Historische IGLs dürfen grundsätzlich
         * auf allen vier Rollen eingesetzt werden.
         *
         * Das Rating bleibt trotzdem rollenabhängig.
         */
        if ($player->is_igl) {
            $allowedForIgl = [
                'entry',
                'flex',
                'support',
                'igl',
            ];

            if (
                in_array(
                    $requiredRole->slug,
                    $allowedForIgl,
                    true
                )
            ) {
                return;
            }
        }

        /*
         * Normale Eligibility über die
         * event_team_player_roles Tabelle.
         */
        $eligible = $player
            ->roles()
            ->where(
                'role_id',
                $requiredRole->id
            )
            ->where(
                'is_eligible',
                true
            )
            ->exists();

        if (!$eligible) {
            throw new RuntimeException(
                sprintf(
                    'Player is not eligible for role %s.',
                    $requiredRole->name
                )
            );
        }
    }
}