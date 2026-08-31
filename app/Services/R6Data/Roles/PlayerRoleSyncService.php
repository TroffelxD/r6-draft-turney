<?php

namespace App\Services\R6Data\Roles;

use App\Models\EventTeamPlayer;
use App\Models\EventTeamPlayerRole;
use App\Models\Role;

class PlayerRoleSyncService
{
    public function sync(
        EventTeamPlayer $player
    ): void {
        $roles = Role::query()
            ->where('type', 'draft')
            ->whereIn(
                'slug',
                [
                    'entry',
                    'flex',
                    'support',
                    'igl',
                ]
            )
            ->get()
            ->keyBy('slug');

        /*
         * Zuerst Ratings synchronisieren.
         *
         * Eligibility wird anschließend
         * separat entschieden.
         */
        $ratings = [
            'entry' => $player->entry_rating,
            'flex' => $player->flex_rating,
            'support' => $player->support_rating,
            'igl' => $player->igl_rating,
        ];

        foreach ($ratings as $slug => $rating) {

            if (!isset($roles[$slug])) {
                continue;
            }

            EventTeamPlayerRole::updateOrCreate(
                [
                    'event_team_player_id' =>
                        $player->id,

                    'role_id' =>
                        $roles[$slug]->id,
                ],
                [
                    'rating' => $rating,
                ]
            );
        }

        $this->applyHistoricalRoles(
            $player,
            $roles
        );
    }

    private function applyHistoricalRoles(
        EventTeamPlayer $player,
        $roles
    ): void {
        /*
         * Wichtig:
         * Wir setzen NICHT automatisch alle
         * Rollen eligible.
         */

        $primary = $this->normalizeRole(
            $player->primary_role
        );

        $secondary = $this->normalizeRole(
            $player->secondary_role
        );

        /*
         * Primary Role
         */
        if (
            $primary !== null
            && isset($roles[$primary])
        ) {
            $this->markRole(
                $player,
                $roles[$primary],
                primary: true,
                secondary: false,
                eligible: true
            );
        }

        /*
         * Secondary Role
         */
        if (
            $secondary !== null
            && isset($roles[$secondary])
        ) {
            $this->markRole(
                $player,
                $roles[$secondary],
                primary: false,
                secondary: true,
                eligible: true
            );
        }

        /*
         * IGL = Wildcard
         */
        if ($player->is_igl) {

            foreach (
                [
                    'entry',
                    'flex',
                    'support',
                    'igl',
                ]
                as $slug
            ) {
                if (!isset($roles[$slug])) {
                    continue;
                }

                $roleRow =
                    EventTeamPlayerRole::firstOrNew([
                        'event_team_player_id' =>
                            $player->id,

                        'role_id' =>
                            $roles[$slug]->id,
                    ]);

                $roleRow->is_eligible = true;

                /*
                 * IGL-Rolle selbst markieren.
                 */
                if ($slug === 'igl') {
                    $roleRow->is_primary =
                        $primary === 'igl';

                    $roleRow->is_secondary =
                        $primary !== 'igl';
                }

                $roleRow->confidence =
                    'high';

                $roleRow->save();
            }
        }
    }

    private function markRole(
        EventTeamPlayer $player,
        Role $role,
        bool $primary,
        bool $secondary,
        bool $eligible
    ): void {
        $row =
            EventTeamPlayerRole::firstOrNew([
                'event_team_player_id' =>
                    $player->id,

                'role_id' =>
                    $role->id,
            ]);

        $row->is_primary = $primary;

        $row->is_secondary = $secondary;

        $row->is_eligible = $eligible;

        $row->confidence = 'high';

        $row->save();
    }

    private function normalizeRole(
        ?string $role
    ): ?string {
        if ($role === null) {
            return null;
        }

        $role = strtolower(
            trim($role)
        );

        return match ($role) {
            'entry',
            'fragger',
            'entry fragger' => 'entry',

            'flex',
            'flex support' => 'flex',

            'support',
            'hard support',
            'hard breach' => 'support',

            'igl',
            'in game leader',
            'in-game leader' => 'igl',

            default => null,
        };
    }
}