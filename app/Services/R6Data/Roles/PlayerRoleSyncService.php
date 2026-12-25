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

            if (! isset($roles[$slug])) {
                continue;
            }

            EventTeamPlayerRole::updateOrCreate(
                [
                    'event_team_player_id' => $player->id,

                    'role_id' => $roles[$slug]->id,
                ],
                [
                    'rating' => $rating,
                ]
            );
        }

        // Reset only imported assignments. Keep manually managed roles intact.
        $player->roles()->whereIn('source', ['profile', 'season'])->update([
            'is_primary' => false, 'is_secondary' => false, 'is_eligible' => false,
            'source' => null, 'source_url' => null, 'confidence' => 'unknown',
        ]);

        // Draft slots are suggestions, never evidence of a historical IGL.
        $player->roles()->where('source', 'draft_fit')->update([
            'is_eligible' => false,
            'source' => null,
            'confidence' => 'unknown',
        ]);
        if (isset($roles[$player->draft_role])) {
            $player->roles()->where('role_id', $roles[$player->draft_role]->id)
                ->whereNull('source')->where('is_primary', false)->where('is_secondary', false)
                ->where('is_eligible', false)
                ->update(['is_eligible' => true, 'source' => 'draft_fit', 'confidence' => 'low']);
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
                ] as $slug
            ) {
                if (! isset($roles[$slug])) {
                    continue;
                }

                $roleRow =
                    EventTeamPlayerRole::firstOrNew([
                        'event_team_player_id' => $player->id,

                        'role_id' => $roles[$slug]->id,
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

                $roleRow->confidence = $player->role_source === 'profile' ? 'medium' : 'high';
                $roleRow->source = $player->role_source;
                $roleRow->source_url = $player->role_source_url;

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
                'event_team_player_id' => $player->id,

                'role_id' => $role->id,
            ]);

        $row->is_primary = $primary;

        $row->is_secondary = $secondary;

        $row->is_eligible = $eligible;

        $row->confidence = $player->role_source === 'profile' ? 'medium' : 'high';
        $row->source = $player->role_source;
        $row->source_url = $player->role_source_url;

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
